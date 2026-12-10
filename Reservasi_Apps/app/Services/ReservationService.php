<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Menu;
use App\Models\Package;
use App\Models\PackageAddon;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public const PAY_AT_RESTAURANT = 'pay_at_restaurant';

    public const BANK_TRANSFER_MANUAL = 'bank_transfer_manual';

    /** @var list<string> */
    public const PAYMENT_METHODS = [
        self::PAY_AT_RESTAURANT,
        self::BANK_TRANSFER_MANUAL,
    ];

    /** @var list<string> */
    public const PAYMENT_STATUSES = [
        'unpaid',
        'pending_verification',
        'paid',
    ];

    /**
     * Explicit state machine. Completed/cancelled are terminal —
     * no correction workflow exists in this academic version.
     *
     * @var array<string, list<string>>
     */
    public const STATUS_TRANSITIONS = [
        Reservation::STATUS_PENDING => [Reservation::STATUS_CONFIRMED, Reservation::STATUS_CANCELLED],
        Reservation::STATUS_CONFIRMED => [Reservation::STATUS_COMPLETED, Reservation::STATUS_CANCELLED],
        Reservation::STATUS_COMPLETED => [],
        Reservation::STATUS_CANCELLED => [],
    ];

    public function __construct(
        protected AvailabilityService $availability,
        protected ReservationCodeService $codes,
        protected GroupBookingService $groups,
    ) {}

    /**
     * Create a reservation from wizard data. All prices are calculated
     * server-side from database values; browser input is never trusted.
     *
     * Concurrency protection: the whole booking runs in a transaction that
     * takes a row-level lock (SELECT ... FOR UPDATE) on the restaurant table
     * row first. Concurrent requests for the SAME table serialize on that
     * lock; the loser re-checks overlap after the winner commits and is
     * rejected. A bare SELECT-without-lock would allow both to pass.
     *
     * @param  array{date: string, start_time: string, duration: int, guests: int, package_id: ?int, items: array<int,int>, table_id: ?int, name: string, phone: string, email: ?string, special_request: ?string, payment_method: string, booking_type?: string, preferred_area_id?: ?int, seating_notes?: ?string, occasion?: ?string, addons?: list<int>}  $data
     */
    public function create(array $data, string $idempotencyKey): Reservation
    {
        $slot = $this->buildSlot($data['date'], $data['start_time'], (int) $data['duration']);

        return DB::transaction(function () use ($data, $slot, $idempotencyKey) {
            $existing = Reservation::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing->load(['table.area', 'preferredArea', 'package', 'items', 'allocatedTables']);
            }

            if (($data['booking_type'] ?? Reservation::BOOKING_STANDARD) === Reservation::BOOKING_GROUP) {
                return $this->createGroup($data, $slot, $idempotencyKey);
            }

            // Serialize concurrent bookings for the same table.
            $table = RestaurantTable::where('id', $data['table_id'])->lockForUpdate()->first();

            $this->validateSlot($slot['start'], $slot['end'], (int) $data['guests']);
            $package = $this->resolvePackage($data['package_id'] ?? null, (int) $data['guests']);
            $items = $this->resolveItems($data['items'] ?? []);
            // Table-only (tanpa paket + tanpa menu) tetap diizinkan di level
            // service untuk admin/concurrency; penegakan "wajib ≥1 menu"
            // dilakukan di wizard (storeStepThree) untuk flow customer standar.
            $this->validateTable($table, $slot['start'], $slot['end'], (int) $data['guests']);
            $paymentMethod = $this->validatePaymentMethod($data['payment_method']);
            $addonIds = $this->groups->resolveAddons($package, array_map('intval', $data['addons'] ?? []));

            $packagePrice = $package ? (float) $package->price : 0.0;
            $itemsTotal = array_sum(array_map(fn ($i) => $i['subtotal'], $items));
            $addonsTotal = $package ? (float) PackageAddon::whereIn('id', $addonIds)->sum('price') : 0.0;
            $subtotal = round($packagePrice + $addonsTotal + $itemsTotal, 2);

            $reservation = Reservation::create([
                'idempotency_key' => $idempotencyKey,
                'reservation_code' => $this->codes->generate(),
                'customer_name' => $data['name'],
                'customer_phone' => $data['phone'],
                'customer_email' => $data['email'] ?? null,
                'guest_count' => (int) $data['guests'],
                'reservation_date' => $slot['start']->toDateString(),
                'start_at' => $slot['start'],
                'end_at' => $slot['end'],
                'restaurant_table_id' => $table->id,
                'package_id' => $package?->id,
                'special_request' => $data['special_request'] ?? null,
                'reservation_status' => Reservation::STATUS_PENDING,
                'payment_method' => $paymentMethod,
                // No payment has been verified at booking time.
                'payment_status' => $paymentMethod === self::BANK_TRANSFER_MANUAL ? 'pending_verification' : 'unpaid',
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'package_snapshot' => $package ? [
                    'id' => $package->id,
                    'name' => $package->name,
                    'price' => (float) $package->price,
                    'addons' => PackageAddon::whereIn('id', $addonIds)->get()
                        ->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'price' => (float) $a->price])->all(),
                ] : null,
            ]);

            foreach ($items as $item) {
                $reservation->items()->create($item);
            }

            return $reservation->load(['table.area', 'preferredArea', 'package', 'items', 'allocatedTables']);
        });
    }

    /**
     * Group / custom-seating request. No single table is held: the booking
     * stays pending until an admin allocates tables and confirms.
     *
     * @param  array{start: Carbon, end: Carbon}  $slot
     */
    protected function createGroup(array $data, array $slot, string $idempotencyKey): Reservation
    {
        $guests = (int) $data['guests'];
        $this->validateSlot($slot['start'], $slot['end'], $guests);
        $package = $this->resolvePackage($data['package_id'] ?? null, $guests, true);
        $items = $this->resolveItems($data['items'] ?? []);
        // Grup tanpa paket boleh tanpa menu (area arrangement, menu menyusul).
        $extraMode = $data['extra_mode'] ?? null;
        $extraItems = [];
        if ($package && $guests > (int) $package->max_guests) {
            if (! in_array($extraMode, ['same', 'custom'], true)) {
                // Draft lama tanpa pilihan → default samakan menu paket.
                $extraMode = 'same';
            }
            if ($extraMode === 'custom') {
                $extraItems = $this->resolveItems($data['extra_items'] ?? [], ' (tamu tambahan)');
                if (empty($extraItems)) {
                    throw ValidationException::withMessages(['menu' => 'Menu tamu tambahan wajib diisi minimal 1.']);
                }
            }
        } else {
            $extraMode = null;
        }
        $addonIds = $this->groups->resolveAddons($package, array_map('intval', $data['addons'] ?? []));
        $paymentMethod = $this->validatePaymentMethod($data['payment_method']);

        $area = Area::find($data['preferred_area_id'] ?? null);
        if (! $area || ! $area->is_active) {
            throw ValidationException::withMessages(['preferred_area' => 'Please choose a preferred area.']);
        }

        $itemsTotal = array_sum(array_map(fn ($i) => $i['subtotal'], $items));
        $extraItemsTotal = array_sum(array_map(fn ($i) => $i['subtotal'], $extraItems));
        $quote = $this->groups->priceQuote($package, $guests, $itemsTotal, $addonIds, $extraMode, $extraItemsTotal, max(0, $guests - (int) ($package?->max_guests ?? 0)));

        $reservation = Reservation::create([
            'idempotency_key' => $idempotencyKey,
            'reservation_code' => $this->codes->generate(),
            'customer_name' => $data['name'],
            'customer_phone' => $data['phone'],
            'customer_email' => $data['email'] ?? null,
            'guest_count' => $guests,
            'reservation_date' => $slot['start']->toDateString(),
            'start_at' => $slot['start'],
            'end_at' => $slot['end'],
            'restaurant_table_id' => null,
            'preferred_area_id' => $area->id,
            'package_id' => $package?->id,
            'special_request' => $data['special_request'] ?? null,
            'occasion' => $data['occasion'] ?? null,
            'seating_notes' => $data['seating_notes'] ?? null,
            'reservation_status' => Reservation::STATUS_PENDING,
            'booking_type' => Reservation::BOOKING_GROUP,
            'arrangement_status' => Reservation::ARRANGEMENT_PENDING_REVIEW,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentMethod === self::BANK_TRANSFER_MANUAL ? 'pending_verification' : 'unpaid',
            'subtotal' => $quote['total'],
            'total_amount' => $quote['total'],
            'quoted_total' => null,
            'is_estimate' => $quote['is_estimate'],
            'package_snapshot' => $package ? [
                'id' => $package->id,
                'name' => $package->name,
                'price' => (float) $package->price,
                'pricing_policy' => $package->pricing_policy,
                'included_guests' => $package->max_guests,
                'additional_guests' => max(0, $guests - $package->max_guests),
                'extra_mode' => $extraMode,
                'addons' => $quote['addons'],
                'surcharge_label' => $quote['surcharge_label'],
                'surcharge' => $quote['surcharge'],
            ] : null,
        ]);

        foreach (array_merge($items, $extraItems) as $item) {
            $reservation->items()->create($item);
        }

        return $reservation->load(['table.area', 'preferredArea', 'package', 'items', 'allocatedTables']);
    }

    /**
     * @return array{start: Carbon, end: Carbon}
     */
    public function buildSlot(string $date, string $startTime, int $duration): array
    {
        $tz = config('dresto.reservation.timezone', 'Asia/Kuala_Lumpur');
        $start = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$startTime}", $tz);
        if (! $start) {
            throw ValidationException::withMessages(['start_time' => 'Invalid date or time.']);
        }

        return ['start' => $start->copy(), 'end' => $start->copy()->addMinutes($duration)];
    }

    protected function validateSlot(Carbon $start, Carbon $end, int $guests): void
    {
        $tz = config('dresto.reservation.timezone', 'Asia/Kuala_Lumpur');
        $now = Carbon::now($tz);
        $cfg = config('dresto.reservation');

        if ($start->lt($now)) {
            throw ValidationException::withMessages(['date' => 'Reservations cannot be made in the past.']);
        }

        if ($start->gt($now->copy()->addDays($cfg['max_advance_days']))) {
            throw ValidationException::withMessages(['date' => 'Reservations open up to '.$cfg['max_advance_days'].' days ahead.']);
        }

        if ($guests < $cfg['min_guests'] || $guests > $cfg['max_guests']) {
            throw ValidationException::withMessages(['guests' => 'Guest count must be between '.$cfg['min_guests'].' and '.$cfg['max_guests'].'.']);
        }

        $open = Carbon::createFromFormat('Y-m-d H:i', $start->format('Y-m-d').' '.$cfg['open_time'], $tz);
        $close = Carbon::createFromFormat('Y-m-d H:i', $start->format('Y-m-d').' '.$cfg['close_time'], $tz);

        if ($start->lt($open) || $end->gt($close)) {
            throw ValidationException::withMessages([
                'start_time' => 'Reservations must be within operating hours ('.$cfg['open_time'].'–'.$cfg['close_time'].').',
            ]);
        }
    }

    protected function resolvePackage(?int $packageId, int $guests, bool $allowOverflow = false): ?Package
    {
        if (! $packageId) {
            return null;
        }

        $package = Package::with('addons')->find($packageId);

        if (! $package || ! $package->is_active) {
            throw ValidationException::withMessages(['package' => 'The selected package is not available.']);
        }

        if ($guests < $package->min_guests) {
            throw ValidationException::withMessages([
                'package' => "This package needs at least {$package->min_guests} guests.",
            ]);
        }

        // Over-max is rejected for standard bookings; group bookings handle
        // the overflow via the custom-seating arrangement flow instead.
        if (! $allowOverflow && $guests > $package->max_guests) {
            throw ValidationException::withMessages([
                'package' => "This package serves {$package->min_guests}–{$package->max_guests} guests.",
            ]);
        }

        return $package;
    }

    /**
     * @param  array<int,int>  $quantities  menu_id => qty
     * @return list<array{menu_id: int, menu_name_snapshot: string, unit_price_snapshot: float, quantity: int, subtotal: float}>
     */
    public function resolveItems(array $quantities, string $nameSuffix = ''): array
    {
        $items = [];
        $maxQty = (int) config('groups.max_dish_qty', 100);
        foreach ($quantities as $menuId => $qty) {
            $qty = (int) $qty;
            if ($qty <= 0) {
                continue;
            }
            if ($qty > $maxQty) {
                throw ValidationException::withMessages(['menu' => "Maximum {$maxQty} servings per dish."]);
            }

            $menu = Menu::find((int) $menuId);
            if (! $menu || ! $menu->is_active || ! $menu->is_available) {
                throw ValidationException::withMessages(['menu' => 'A selected dish is no longer available.']);
            }

            $price = (float) $menu->price;
            $items[] = [
                'menu_id' => $menu->id,
                'menu_name_snapshot' => $menu->name.$nameSuffix,
                'unit_price_snapshot' => $price,
                'quantity' => $qty,
                'subtotal' => round($price * $qty, 2),
            ];
        }

        return $items;
    }

    protected function validateTable(?RestaurantTable $table, Carbon $start, Carbon $end, int $guests): void
    {
        if (! $table || ! $table->is_active) {
            throw ValidationException::withMessages(['table' => 'Please choose a table.']);
        }

        $check = $this->availability->checkTable($table->id, $start, $end, $guests);

        if (! $check['eligible']) {
            throw ValidationException::withMessages([
                'table' => match ($check['reason']) {
                    'maintenance' => 'This table is under maintenance. Please choose another.',
                    'capacity' => 'This table does not fit your party size.',
                    default => 'This table was just booked. Please choose another.',
                },
            ]);
        }
    }

    protected function validatePaymentMethod(string $method): string
    {
        if (! in_array($method, self::PAYMENT_METHODS, true)) {
            throw ValidationException::withMessages(['payment_method' => 'Invalid payment method.']);
        }

        return $method;
    }

    /**
     * Admin: move a reservation to a new status per STATUS_TRANSITIONS.
     */
    public function changeStatus(Reservation $reservation, string $to): Reservation
    {
        $allowed = self::STATUS_TRANSITIONS[$reservation->reservation_status] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw ValidationException::withMessages([
                'reservation_status' => "Cannot move reservation from {$reservation->reservation_status} to {$to}.",
            ]);
        }

        // Group requests must go through the arrangement workflow so seat
        // allocation is validated — never direct-confirm an unarranged group.
        if ($reservation->isGroup() && $to === Reservation::STATUS_CONFIRMED
            && $reservation->arrangement_status !== Reservation::ARRANGEMENT_CONFIRMED) {
            throw ValidationException::withMessages([
                'reservation_status' => 'Group request needs an approved seating arrangement first.',
            ]);
        }

        $reservation->update(['reservation_status' => $to]);

        return $reservation->fresh(['table.area', 'preferredArea', 'package', 'items', 'allocatedTables']);
    }

    /**
     * Admin: edit slot/table/party/contact of a pending/confirmed booking.
     * Reuses the authoritative customer booking rules (hours, capacity,
     * maintenance, package eligibility, overlap) inside a transaction.
     * Locks involved table rows in ascending ID order to avoid deadlocks;
     * the edited reservation itself is excluded from overlap checks.
     * Money snapshots are preserved (totals frozen).
     *
     * @param  array{date: string, start_time: string, duration: int, guests: int, table_id: int, name: string, phone: string, email: ?string, special_request: ?string}  $data
     */
    public function updateBooking(Reservation $reservation, array $data): Reservation
    {
        if ($reservation->isGroup()) {
            throw ValidationException::withMessages([
                'booking_type' => 'Group bookings are managed via the seating arrangement workflow.',
            ]);
        }
        if (! in_array($reservation->reservation_status, [Reservation::STATUS_PENDING, Reservation::STATUS_CONFIRMED], true)) {
            throw ValidationException::withMessages([
                'reservation_status' => 'Only pending or confirmed reservations can be edited.',
            ]);
        }

        $slot = $this->buildSlot($data['date'], $data['start_time'], (int) $data['duration']);
        $guests = (int) $data['guests'];

        return DB::transaction(function () use ($reservation, $data, $slot, $guests) {
            $ids = collect([$reservation->restaurant_table_id, (int) $data['table_id']])
                ->unique()->sort()->values();
            $tables = RestaurantTable::whereIn('id', $ids)->lockForUpdate()->orderBy('id')->get()->keyBy('id');
            $table = $tables->get((int) $data['table_id']);

            $this->validateSlot($slot['start'], $slot['end'], $guests);
            if ($reservation->package_id) {
                $this->resolvePackage($reservation->package_id, $guests);
            }
            $this->validateTableExcluding($table, $slot['start'], $slot['end'], $guests, $reservation->id);

            $reservation->update([
                'customer_name' => $data['name'],
                'customer_phone' => $data['phone'],
                'customer_email' => $data['email'] ?? null,
                'guest_count' => $guests,
                'reservation_date' => $slot['start']->toDateString(),
                'start_at' => $slot['start'],
                'end_at' => $slot['end'],
                'restaurant_table_id' => $table->id,
                'special_request' => $data['special_request'] ?? null,
            ]);

            return $reservation->fresh(['table.area', 'preferredArea', 'package', 'items', 'allocatedTables']);
        });
    }

    protected function validateTableExcluding(?RestaurantTable $table, Carbon $start, Carbon $end, int $guests, int $excludeId): void
    {
        if (! $table || ! $table->is_active) {
            throw ValidationException::withMessages(['table' => 'Please choose a table.']);
        }

        $check = $this->availability->checkTable($table->id, $start, $end, $guests, $excludeId);

        if (! $check['eligible']) {
            throw ValidationException::withMessages([
                'table' => match ($check['reason']) {
                    'maintenance' => 'This table is under maintenance. Please choose another.',
                    'capacity' => 'This table does not fit the party size.',
                    default => 'This table is already booked for the new time.',
                },
            ]);
        }
    }

    /**
     * Admin: record or correct payment. Moving to paid stamps paid_at
     * server-side; moving away clears it. Never automatic — staff only.
     */
    public function recordPayment(Reservation $reservation, string $status, ?string $method, ?string $reference): Reservation
    {
        if (! in_array($status, self::PAYMENT_STATUSES, true)) {
            throw ValidationException::withMessages(['payment_status' => 'Invalid payment status.']);
        }
        if ($method !== null && ! in_array($method, self::PAYMENT_METHODS, true)) {
            throw ValidationException::withMessages(['payment_method' => 'Invalid payment method.']);
        }
        if ($reservation->reservation_status === Reservation::STATUS_CANCELLED) {
            throw ValidationException::withMessages(['payment_status' => 'Cancelled reservations are frozen.']);
        }

        $reservation->update([
            'payment_status' => $status,
            'payment_method' => $method ?? $reservation->payment_method,
            'payment_reference' => $reference,
            'paid_at' => $status === 'paid' ? Carbon::now(config('dresto.reservation.timezone')) : null,
        ]);

        return $reservation->fresh(['table.area', 'preferredArea', 'package', 'items', 'allocatedTables']);
    }

    // ---------- group arrangement workflow (admin) ----------

    /**
     * Save a proposed table set for a group request (replaces any previous
     * proposal). Tables are locked in ascending ID order; every table is
     * validated against other bookings. Stale tables fail the whole proposal.
     *
     * @param  list<int>  $tableIds
     */
    public function proposeAllocation(Reservation $reservation, array $tableIds, ?string $adminNotes, ?float $quotedTotal): Reservation
    {
        $this->assertGroupEditable($reservation);
        $tableIds = array_values(array_unique(array_map('intval', $tableIds)));
        if (empty($tableIds)) {
            throw ValidationException::withMessages(['tables' => 'Select at least one table.']);
        }

        return DB::transaction(function () use ($reservation, $tableIds, $adminNotes, $quotedTotal) {
            $tables = RestaurantTable::whereIn('id', $tableIds)->lockForUpdate()->orderBy('id')->get();
            if ($tables->count() !== count($tableIds)) {
                throw ValidationException::withMessages(['tables' => 'A selected table does not exist.']);
            }

            foreach ($tables as $table) {
                $this->validateAllocationTable($table, $reservation);
            }

            $reservation->allocations()->delete();
            $reservation->allocations()->createMany(
                array_map(fn ($id) => ['restaurant_table_id' => $id], $tableIds)
            );

            $reservation->update([
                'arrangement_status' => Reservation::ARRANGEMENT_PROPOSED,
                'admin_notes' => $adminNotes,
                'quoted_total' => $quotedTotal,
            ]);

            return $reservation->fresh(['table.area', 'preferredArea', 'package', 'items', 'allocatedTables.area']);
        });
    }

    /**
     * Move the arrangement to another state with side effects:
     * confirmed requires a sufficient, still-valid allocation and confirms
     * the reservation; rejected cancels the reservation (tables released).
     */
    public function setArrangementStatus(Reservation $reservation, string $to, ?string $adminNotes = null, ?float $quotedTotal = null): Reservation
    {
        $this->assertGroupEditable($reservation);
        $allowed = Reservation::ARRANGEMENT_TRANSITIONS[$reservation->arrangement_status] ?? [];
        if (! in_array($to, $allowed, true)) {
            throw ValidationException::withMessages([
                'arrangement_status' => "Cannot move arrangement from {$reservation->arrangement_status} to {$to}.",
            ]);
        }

        if ($to === Reservation::ARRANGEMENT_CONFIRMED) {
            return $this->confirmArrangement($reservation, $adminNotes, $quotedTotal);
        }

        return DB::transaction(function () use ($reservation, $to, $adminNotes, $quotedTotal) {
            $reservation->update(array_filter([
                'arrangement_status' => $to,
                'admin_notes' => $adminNotes ?? $reservation->admin_notes,
                'quoted_total' => $quotedTotal,
            ], fn ($v, $k) => $k !== 'quoted_total' || $v !== null, ARRAY_FILTER_USE_BOTH)
                + ($to === Reservation::ARRANGEMENT_REJECTED ? ['reservation_status' => Reservation::STATUS_CANCELLED] : []));

            return $reservation->fresh(['table.area', 'preferredArea', 'package', 'items', 'allocatedTables.area']);
        });
    }

    protected function confirmArrangement(Reservation $reservation, ?string $adminNotes, ?float $quotedTotal): Reservation
    {
        return DB::transaction(function () use ($reservation, $adminNotes, $quotedTotal) {
            $allocated = $reservation->allocations()->pluck('restaurant_table_id')->all();
            if (empty($allocated)) {
                throw ValidationException::withMessages(['tables' => 'Allocate tables before confirming.']);
            }

            sort($allocated);
            $tables = RestaurantTable::whereIn('id', $allocated)->lockForUpdate()->orderBy('id')->get();
            if ($tables->count() !== count($allocated)) {
                throw ValidationException::withMessages(['tables' => 'An allocated table no longer exists.']);
            }

            $seats = 0;
            foreach ($tables as $table) {
                $this->validateAllocationTable($table, $reservation);
                $seats += $table->capacity;
            }

            if ($seats < $reservation->guest_count) {
                throw ValidationException::withMessages([
                    'tables' => "Allocated seats ({$seats}) are fewer than {$reservation->guest_count} guests. Cannot confirm.",
                ]);
            }

            $reservation->update(array_filter([
                'arrangement_status' => Reservation::ARRANGEMENT_CONFIRMED,
                'reservation_status' => Reservation::STATUS_CONFIRMED,
                'admin_notes' => $adminNotes ?? $reservation->admin_notes,
                'quoted_total' => $quotedTotal,
            ], fn ($v, $k) => $k !== 'quoted_total' || $v !== null, ARRAY_FILTER_USE_BOTH));

            return $reservation->fresh(['table.area', 'preferredArea', 'package', 'items', 'allocatedTables.area']);
        });
    }

    protected function validateAllocationTable(RestaurantTable $table, Reservation $reservation): void
    {
        if (! $table->is_active) {
            throw ValidationException::withMessages(['tables' => "Table {$table->table_number} is deactivated."]);
        }
        if ($table->operational_status !== 'available') {
            throw ValidationException::withMessages(['tables' => "Table {$table->table_number} is under maintenance."]);
        }

        $check = $this->availability->checkTable(
            $table->id, $reservation->start_at, $reservation->end_at, 1, $reservation->id
        );
        if (! $check['eligible'] && $check['reason'] === 'reserved') {
            throw ValidationException::withMessages(['tables' => "Table {$table->table_number} is already booked for this time."]);
        }
        if (! $check['eligible']) {
            throw ValidationException::withMessages(['tables' => "Table {$table->table_number} cannot be used ({$check['reason']})."]);
        }
    }

    protected function assertGroupEditable(Reservation $reservation): void
    {
        if (! $reservation->isGroup()) {
            throw ValidationException::withMessages(['booking_type' => 'Not a group booking.']);
        }
        if (in_array($reservation->arrangement_status, [Reservation::ARRANGEMENT_CONFIRMED, Reservation::ARRANGEMENT_REJECTED], true)) {
            throw ValidationException::withMessages(['arrangement_status' => 'This arrangement is already decided.']);
        }
        if (in_array($reservation->reservation_status, [Reservation::STATUS_COMPLETED, Reservation::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages(['reservation_status' => 'This reservation is closed.']);
        }
    }
}
