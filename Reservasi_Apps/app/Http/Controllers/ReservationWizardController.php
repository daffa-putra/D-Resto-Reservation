<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reservation\CheckRequest;
use App\Http\Requests\Reservation\ConfirmRequest;
use App\Http\Requests\Reservation\StepFiveRequest;
use App\Http\Requests\Reservation\StepOneRequest;
use App\Http\Requests\Reservation\StepThreeRequest;
use App\Http\Requests\Reservation\StepTwoRequest;
use App\Models\Area;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Package;
use App\Models\PackageAddon;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\AvailabilityService;
use App\Services\GroupBookingService;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationWizardController extends Controller
{
    public function __construct(
        protected AvailabilityService $availability,
        protected ReservationService $bookings,
        protected GroupBookingService $groups,
    ) {}

    // ---------- entry ----------

    public function start(Request $request): View|RedirectResponse
    {
        $draft = $request->session()->get('reservation.draft', []);
        if (empty($draft['idempotency_key'])) {
            $draft['idempotency_key'] = (string) Str::uuid();
            $request->session()->put('reservation.draft', $draft);
        }

        $progress = (int) $request->session()->get('reservation.progress', 0);
        $hasContent = ! empty($draft['date']) || ! empty($draft['guests']) || ! empty($draft['package_id']) || ! empty($draft['items']);

        // Jika ada draft yang belum selesai, tawarkan Resume / Start Over
        // alih-alih langsung melompat ke step tengah.
        if ($hasContent && $progress > 0) {
            $package = ! empty($draft['package_id']) ? Package::find($draft['package_id']) : null;

            return view('reservation.resume', [
                'draft' => $draft,
                'progress' => $progress,
                'package' => $package,
                'nextStep' => min($progress + 1, 6),
            ]);
        }

        return redirect()->route('reservation.step', ['step' => min($progress + 1, 6)]);
    }

    public function restart(Request $request): RedirectResponse
    {
        $request->session()->forget('reservation');

        return redirect()->route('reservation.step', ['step' => 1]);
    }

    // ---------- steps ----------

    public function show(Request $request, int $step): View|RedirectResponse
    {
        if ($step < 1 || $step > 6) {
            abort(404);
        }

        $draft = $request->session()->get('reservation.draft', []);
        if (empty($draft['idempotency_key'])) {
            $draft['idempotency_key'] = (string) Str::uuid();
            $request->session()->put('reservation.draft', $draft);
        }
        $progress = (int) $request->session()->get('reservation.progress', 0);

        if ($step > 1 && $progress < $step - 1) {
            return redirect()->route('reservation.step', ['step' => $progress + 1]);
        }

        return match ($step) {
            1 => view('reservation.steps.step1', $this->stepOneData($draft)),
            2 => view('reservation.steps.step2', $this->stepTwoData($draft)),
            3 => view('reservation.steps.step3', $this->stepThreeData($draft)),
            4 => $this->showStepFour($request, $draft),
            5 => view('reservation.steps.step5', ['draft' => $draft]),
            6 => $this->showSummary($draft),
        };
    }

    // ----- step 1: date/time/guests -----

    public function storeStepOne(StepOneRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $draft = $request->session()->get('reservation.draft', []);
        $slotChanged = ($draft['date'] ?? null) !== $data['date']
            || ($draft['start_time'] ?? null) !== $data['start_time']
            || ($draft['duration'] ?? null) !== (int) $data['duration'];
        $guestsChanged = ($draft['guests'] ?? null) !== (int) $data['guests'];

        $draft = array_merge($draft, [
            'date' => $data['date'],
            'start_time' => $data['start_time'],
            'duration' => (int) $data['duration'],
            'guests' => (int) $data['guests'],
            'group_requested' => $request->boolean('group_requested'),
            'idempotency_key' => $draft['idempotency_key'] ?? (string) Str::uuid(),
        ]);

        if ($slotChanged) {
            unset($draft['table_id']);
        }
        if ($guestsChanged) {
            unset($draft['table_id']);
            unset($draft['preferred_area_id']);
            $this->dropIneligiblePackage($draft);
        }

        $request->session()->put('reservation.draft', $draft);
        $request->session()->put('reservation.progress', max(1, (int) $request->session()->get('reservation.progress', 0)));

        return redirect()->route('reservation.step', ['step' => 2]);
    }

    // ----- step 2: package -----

    public function storeStepTwo(StepTwoRequest $request): RedirectResponse
    {
        $this->requireSlot($request);
        $data = $request->validated();
        $draft = $request->session()->get('reservation.draft', []);

        $packageId = ! empty($data['skip_package']) ? null : ($data['package_id'] ?? null);

        if ($packageId) {
            $package = Package::find($packageId);
            if (! $package || ! $package->is_active) {
                throw ValidationException::withMessages(['package_id' => 'The selected package is not available.']);
            }
            // Under-minimum stays rejected; over-maximum flows into the
            // group arrangement instead of blocking the customer.
            if ($draft['guests'] < $package->min_guests) {
                throw ValidationException::withMessages([
                    'package_id' => "This package needs at least {$package->min_guests} guests.",
                ]);
            }
            // Tamu melebihi paket → wajib konfirmasi eksplisit dulu.
            $over = (int) $draft['guests'] > (int) $package->max_guests;
            if ($over && ! $request->boolean('extra_confirm')) {
                return redirect()->route('reservation.step', ['step' => 2])
                    ->withInput()
                    ->with('over_confirm', [
                        'package_name' => $package->name,
                        'max' => (int) $package->max_guests,
                        'guests' => (int) $draft['guests'],
                        'extra' => (int) $draft['guests'] - (int) $package->max_guests,
                    ])
                    ->withErrors(['package_id' => "Tamu anda melebihi paket ({$package->max_guests} maks, anda {$draft['guests']}). Pastikan anda yakin sebelum lanjut."]);
            }
        }

        if (($draft['package_id'] ?? null) != $packageId) {
            $draft['addons'] = [];
            unset($draft['preferred_area_id']);
            unset($draft['extra_mode'], $draft['extra_items'], $draft['over_confirmed']);
        }
        $draft['package_id'] = $packageId;
        $draft['over_confirmed'] = $packageId && (int) $draft['guests'] > (int) ($package->max_guests ?? PHP_INT_MAX)
            ? true
            : ($draft['over_confirmed'] ?? false);
        if (! $packageId) {
            unset($draft['extra_mode'], $draft['extra_items'], $draft['over_confirmed']);
        }
        $draft['addons'] = $packageId
            ? $this->groups->resolveAddons($package ?? Package::find($packageId), array_map('intval', (array) ($data['addons'] ?? [])))
            : [];
        unset($draft['table_id']);
        $request->session()->put('reservation.draft', $draft);
        $request->session()->put('reservation.progress', max(2, (int) $request->session()->get('reservation.progress', 0)));

        return redirect()->route('reservation.step', ['step' => 3]);
    }

    // ----- step 3: menu items -----

    public function storeStepThree(StepThreeRequest $request): RedirectResponse
    {
        $this->requireSlot($request);
        $validated = $request->validated();
        $draft = $request->session()->get('reservation.draft', []);
        $package = ! empty($draft['package_id']) ? Package::find($draft['package_id']) : null;
        $guests = (int) ($draft['guests'] ?? 0);
        $over = $package && $guests > (int) $package->max_guests;

        $resolve = function (array $raw, string $field): array {
            $out = [];
            foreach ($raw as $menuId => $qty) {
                $qty = (int) $qty;
                if ($qty <= 0) {
                    continue;
                }
                $menu = Menu::find((int) $menuId);
                if (! $menu || ! $menu->is_active || ! $menu->is_available) {
                    throw ValidationException::withMessages([$field => 'A selected dish is no longer available.']);
                }
                $out[(int) $menuId] = $qty;
            }

            return $out;
        };

        $items = $resolve((array) ($validated['items'] ?? []), 'items');

        // Tanpa paket + NON-grup (meja standar) → wajib minimal 1 menu.
        // Grup tanpa paket boleh lanjut tanpa menu (susunan area dulu).
        $isGroup = $this->groupMode($draft)['group'];
        if (! $package && empty($items) && ! $isGroup) {
            throw ValidationException::withMessages(['items' => 'Tanpa paket anda wajib memilih minimal 1 menu.']);
        }

        $extraMode = $validated['extra_mode'] ?? ($draft['extra_mode'] ?? null);
        $extraItems = [];

        if ($over) {
            // Tamu lebih → wajib pilih perlakuan tamu tambahan.
            $extraMode = $validated['extra_mode'] ?? null;
            if (! in_array($extraMode, ['same', 'custom'], true)) {
                throw ValidationException::withMessages(['extra_mode' => 'Pilih perlakuan untuk tamu tambahan: samakan menu paket atau pilih menu berbeda.']);
            }
            if ($extraMode === 'custom') {
                $extraItems = $resolve((array) ($validated['extra_items'] ?? []), 'extra_items');
                if (empty($extraItems)) {
                    throw ValidationException::withMessages(['extra_items' => 'Anda memilih menu berbeda — wajib isi minimal 1 menu untuk tamu tambahan.']);
                }
            }
        } else {
            $extraMode = null;
        }

        $draft['items'] = $items;
        $draft['extra_mode'] = $extraMode;
        $draft['extra_items'] = $extraItems;
        $request->session()->put('reservation.draft', $draft);
        $request->session()->put('reservation.progress', max(3, (int) $request->session()->get('reservation.progress', 0)));

        return redirect()->route('reservation.step', ['step' => 4]);
    }

    // ----- step 4: table OR preferred area -----

    public function storeStepFour(Request $request): RedirectResponse
    {
        $slot = $this->requireSlot($request);
        $draft = $request->session()->get('reservation.draft', []);

        if ($this->groupMode($draft)['group']) {
            $data = $request->validate([
                'preferred_area_id' => ['required', 'integer', 'exists:areas,id'],
                'seating_notes' => ['nullable', 'string', 'max:1000'],
                'occasion' => ['nullable', 'string', 'max:80'],
            ]);
            $area = Area::find($data['preferred_area_id']);
            if (! $area || ! $area->is_active) {
                throw ValidationException::withMessages(['preferred_area_id' => 'Please choose a preferred area.']);
            }
            $draft['preferred_area_id'] = $area->id;
            $draft['seating_notes'] = $data['seating_notes'] ?? null;
            $draft['occasion'] = $data['occasion'] ?? null;
            unset($draft['table_id']);
            $request->session()->put('reservation.draft', $draft);
            $request->session()->put('reservation.progress', max(4, (int) $request->session()->get('reservation.progress', 0)));

            return redirect()->route('reservation.step', ['step' => 5]);
        }

        $tableId = (int) $request->validate(['table_id' => ['required', 'integer', 'exists:restaurant_tables,id']])['table_id'];

        $check = $this->availability->checkTable($tableId, $slot['start'], $slot['end'], $draft['guests']);

        if (! $check['eligible']) {
            throw ValidationException::withMessages([
                'table_id' => match ($check['reason']) {
                    'maintenance' => 'This table is under maintenance. Please choose another.',
                    'capacity' => 'This table does not fit your party size.',
                    default => 'This table was just booked. Please choose another.',
                },
            ]);
        }

        $draft['table_id'] = $tableId;
        $request->session()->put('reservation.draft', $draft);
        $request->session()->put('reservation.progress', max(4, (int) $request->session()->get('reservation.progress', 0)));

        return redirect()->route('reservation.step', ['step' => 5]);
    }

    // ----- step 5: customer -----

    public function storeStepFive(StepFiveRequest $request): RedirectResponse
    {
        $this->requireSeating($request);
        $data = $request->validated();
        $draft = $request->session()->get('reservation.draft', []);

        $draft = array_merge($draft, [
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'special_request' => $data['special_request'] ?? null,
        ]);

        $request->session()->put('reservation.draft', $draft);
        $request->session()->put('reservation.progress', max(5, (int) $request->session()->get('reservation.progress', 0)));

        return redirect()->route('reservation.step', ['step' => 6]);
    }

    // ----- step 6: summary + POST /reservation confirm -----

    public function confirm(ConfirmRequest $request): RedirectResponse
    {
        $slot = $this->requireSeating($request);
        $draft = $request->session()->get('reservation.draft', []);
        $mode = $this->groupMode($draft);

        if (empty($draft['name']) || empty($draft['phone'])) {
            return redirect()->route('reservation.step', ['step' => 5]);
        }

        if (empty($draft['name']) || empty($draft['phone'])) {
            return redirect()->route('reservation.step', ['step' => 5]);
        }

        if (($draft['idempotency_key'] ?? null) !== $request->validated()['idempotency_key']) {
            return redirect()->route('reservation.step', ['step' => 1])
                ->withErrors(['session' => 'Your session expired. Please start again.']);
        }

        try {
            $reservation = $this->bookings->create([
                'date' => $draft['date'],
                'start_time' => $draft['start_time'],
                'duration' => $draft['duration'],
                'guests' => $draft['guests'],
                'package_id' => $draft['package_id'] ?? null,
                'items' => $draft['items'] ?? [],
                'extra_items' => $draft['extra_items'] ?? [],
                'extra_mode' => $draft['extra_mode'] ?? null,
                'addons' => $draft['addons'] ?? [],
                'table_id' => $mode['group'] ? null : ($draft['table_id'] ?? null),
                'booking_type' => $mode['group'] ? Reservation::BOOKING_GROUP : Reservation::BOOKING_STANDARD,
                'preferred_area_id' => $draft['preferred_area_id'] ?? null,
                'seating_notes' => $draft['seating_notes'] ?? null,
                'occasion' => $draft['occasion'] ?? null,
                'name' => $draft['name'],
                'phone' => $draft['phone'],
                'email' => $draft['email'] ?? null,
                'special_request' => $draft['special_request'] ?? null,
                'payment_method' => $request->validated()['payment_method'],
            ], $draft['idempotency_key']);
        } catch (ValidationException $e) {
            return $this->redirectForBookingError($request, $e);
        }

        $request->session()->forget('reservation');

        return redirect()->route('reservation.success', ['code' => $reservation->reservation_code]);
    }

    public function success(string $code): View
    {
        $reservation = Reservation::with(['table.area', 'preferredArea', 'package', 'items', 'allocatedTables'])
            ->where('reservation_code', Str::upper($code))
            ->firstOrFail();

        return view('reservation.success', ['reservation' => $reservation]);
    }

    // ----- availability JSON -----

    public function availability(StepOneRequest $request)
    {
        $data = $request->validated();
        $tz = config('dresto.reservation.timezone');
        $start = Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['start_time'], $tz);
        $end = $start->copy()->addMinutes((int) $data['duration']);

        $tables = RestaurantTable::with('area')->where('is_active', true)->orderBy('id')->get();

        return response()->json([
            'start' => $start->toIso8601String(),
            'end' => $end->toIso8601String(),
            'tables' => $tables->map(function ($table) use ($start, $end, $data) {
                $check = $this->availability->checkTable($table->id, $start, $end, (int) $data['guests']);

                return [
                    'id' => $table->id,
                    'number' => $table->table_number,
                    'area' => $table->area->name ?? '',
                    'capacity' => $table->capacity,
                    'eligible' => $check['eligible'],
                    'reason' => $check['reason'],
                ];
            })->values(),
        ]);
    }

    // ---------- check / tracking ----------

    public function checkForm(): View
    {
        return view('reservation.check');
    }

    public function checkResult(CheckRequest $request): View|RedirectResponse
    {
        $data = $request->validated();

        $reservation = Reservation::with(['table.area', 'preferredArea', 'package', 'items', 'allocatedTables'])
            ->where('reservation_code', Str::upper(trim($data['code'])))
            ->where('customer_phone', trim($data['phone']))
            ->first();

        if (! $reservation) {
            return back()->withInput($request->only('code'))
                ->withErrors(['code' => 'No reservation matches that code and phone number.']);
        }

        return view('reservation.check-result', [
            'reservation' => $reservation,
            'maskedPhone' => $this->maskPhone($reservation->customer_phone),
        ]);
    }

    // ---------- helpers ----------

    /**
     * @return array{start: Carbon, end: Carbon}
     */
    protected function requireSlot(Request $request): array
    {
        $draft = $request->session()->get('reservation.draft', []);

        if (empty($draft['date']) || empty($draft['start_time']) || empty($draft['duration']) || empty($draft['guests'])) {
            throw new HttpResponseException(redirect()->route('reservation.step', ['step' => 1]));
        }

        return $this->bookings->buildSlot($draft['date'], $draft['start_time'], (int) $draft['duration']) + ['guests' => (int) $draft['guests']];
    }

    /**
     * @return array{start: Carbon, end: Carbon}
     */
    protected function requireSeating(Request $request): array
    {
        $slot = $this->requireSlot($request);
        $draft = $request->session()->get('reservation.draft', []);

        if ($this->groupMode($draft)['group']) {
            if (empty($draft['preferred_area_id'])) {
                throw new HttpResponseException(redirect()->route('reservation.step', ['step' => 4]));
            }

            return $slot;
        }

        if (empty($draft['table_id'])) {
            throw new HttpResponseException(redirect()->route('reservation.step', ['step' => 4]));
        }

        return $slot;
    }

    /**
     * Decide standard vs group mode for the current draft.
     *
     * @return array{group: bool, analysis: array}
     */
    protected function groupMode(array $draft): array
    {
        $guests = (int) ($draft['guests'] ?? 0);
        $package = ! empty($draft['package_id']) ? Package::find($draft['package_id']) : null;
        $analysis = $this->groups->analyze($guests, $package, (bool) ($draft['group_requested'] ?? false));

        return ['group' => $analysis['is_group'], 'analysis' => $analysis];
    }

    protected function stepOneData(array $draft): array
    {
        return [
            'draft' => $draft,
            'durations' => config('dresto.reservation.durations'),
            'open' => config('dresto.reservation.open_time'),
            'close' => config('dresto.reservation.close_time'),
            'maxGuests' => config('dresto.reservation.max_guests'),
            'largestTable' => $this->groups->largestTableCapacity(),
        ];
    }

    protected function stepTwoData(array $draft): array
    {
        $packages = Package::with('addons')->where('is_active', true)->orderBy('id')->get();
        $guests = (int) ($draft['guests'] ?? 0);

        return [
            'draft' => $draft,
            'packages' => $packages,
            'guests' => $guests,
            // Under-minimum stays ineligible; over-maximum is allowed and
            // flows into the group arrangement with extra-seat math.
            'eligible' => $packages->filter(fn ($p) => $guests >= $p->min_guests),
            'addonsSelected' => array_map('intval', (array) ($draft['addons'] ?? [])),
        ];
    }

    protected function stepThreeData(array $draft): array
    {
        $guests = (int) ($draft['guests'] ?? 0);
        $package = ! empty($draft['package_id']) ? Package::find($draft['package_id']) : null;
        $analysis = $this->groups->analyze($guests, $package, (bool) ($draft['group_requested'] ?? false));

        return [
            'draft' => $draft,
            'categories' => Category::with(['menus' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
                ->where('is_active', true)->orderBy('display_order')->get(),
            'selected' => $draft['items'] ?? [],
            'extraSelected' => $draft['extra_items'] ?? [],
            'extraMode' => $draft['extra_mode'] ?? null,
            'package' => $package,
            'guests' => $guests,
            'over' => $package && $guests > (int) $package->max_guests,
            'extraGuests' => $package ? max(0, $guests - (int) $package->max_guests) : 0,
            'analysis' => $analysis,
        ];
    }

    protected function showStepFour(Request $request, array $draft): View|RedirectResponse
    {
        $slot = $this->requireSlot($request);
        $guests = (int) $draft['guests'];

        if ($this->groupMode($draft)['group']) {
            return $this->showStepFourGroup($request, $draft, $slot, $guests);
        }

        $tz = config('dresto.reservation.timezone');
        $tables = RestaurantTable::with('area')->where('is_active', true)->orderBy('id')->get();

        $statuses = [];
        foreach ($tables as $table) {
            $statuses[$table->id] = $this->availability->checkTable($table->id, $slot['start'], $slot['end'], $guests);
        }

        // Previously selected table may have become ineligible; force reselect honestly.
        $selected = isset($draft['table_id']) ? (int) $draft['table_id'] : null;
        $stale = false;
        if ($selected && empty($statuses[$selected]['eligible'])) {
            $draft['table_id'] = null;
            $selected = null;
            $stale = true;
            $request->session()->put('reservation.draft', $draft);
        }

        return view('reservation.steps.step4', [
            'draft' => $draft,
            'tables' => $tables,
            'statuses' => $statuses,
            'selected' => $selected,
            'stale' => $stale,
            'start' => $slot['start']->setTimezone($tz),
            'end' => $slot['end']->setTimezone($tz),
            'areas' => $tables->pluck('area')->filter()->unique('id')->values(),
        ]);
    }

    protected function showStepFourGroup(Request $request, array $draft, array $slot, int $guests): View
    {
        $package = ! empty($draft['package_id']) ? Package::with('addons')->find($draft['package_id']) : null;
        $analysis = $this->groups->analyze($guests, $package, (bool) ($draft['group_requested'] ?? false));

        return view('reservation.steps.step4-group', [
            'draft' => $draft,
            'areas' => $this->groups->candidateAreas($slot['start'], $slot['end'], $guests),
            'analysis' => $analysis,
            'package' => $package,
            'start' => $slot['start'],
            'end' => $slot['end'],
            'largestTable' => $this->groups->largestTableCapacity(),
        ]);
    }

    protected function showSummary(array $draft): View|RedirectResponse
    {
        if ($this->groupMode($draft)['group']) {
            return $this->showGroupSummary($draft);
        }

        if (empty($draft['table_id']) || empty($draft['name']) || empty($draft['phone']) || empty($draft['date'])) {
            $target = empty($draft['date']) ? 1 : (empty($draft['table_id']) ? 4 : 5);

            return redirect()->route('reservation.step', ['step' => $target]);
        }

        $slot = $this->bookings->buildSlot($draft['date'], $draft['start_time'], (int) $draft['duration']);
        $guests = (int) $draft['guests'];
        $table = RestaurantTable::with('area')->find($draft['table_id']);

        $check = $this->availability->checkTable($table?->id ?? 0, $slot['start'], $slot['end'], $guests);
        if (! $check['eligible']) {
            return redirect()->route('reservation.step', ['step' => 4])
                ->withErrors(['table_id' => 'Your selected table is no longer available. Please choose another.']);
        }

        $package = ! empty($draft['package_id']) ? Package::with('addons')->find($draft['package_id']) : null;
        if (! empty($draft['package_id']) && (! $package || ! $package->is_active)) {
            return redirect()->route('reservation.step', ['step' => 2])
                ->withErrors(['package_id' => 'The selected package is no longer available.']);
        }

        $lines = [];
        $itemsTotal = 0.0;
        foreach ((array) ($draft['items'] ?? []) as $menuId => $qty) {
            $menu = Menu::find((int) $menuId);
            if (! $menu || ! $menu->is_active || ! $menu->is_available) {
                return redirect()->route('reservation.step', ['step' => 3])
                    ->withErrors(['items' => 'A selected dish is no longer available.']);
            }
            $line = round((float) $menu->price * (int) $qty, 2);
            $itemsTotal += $line;
            $lines[] = ['name' => $menu->name, 'qty' => (int) $qty, 'unit' => (float) $menu->price, 'line' => $line, 'photo' => $menu->photo_path];
        }

        $packagePrice = $package ? (float) $package->price : 0.0;
        $addonsTotal = 0.0;
        $addonLines = [];
        if ($package && ! empty($draft['addons'])) {
            $validAddons = PackageAddon::where('package_id', $package->id)
                ->whereIn('id', array_map('intval', (array) $draft['addons']))
                ->where('is_active', true)->get();
            foreach ($validAddons as $addon) {
                $addonsTotal += (float) $addon->price;
                $addonLines[] = ['name' => $addon->name.' (add-on)', 'qty' => 1, 'unit' => (float) $addon->price, 'line' => round((float) $addon->price, 2), 'photo' => null];
            }
        }
        $total = round($packagePrice + $addonsTotal + $itemsTotal, 2);

        return view('reservation.steps.step6', [
            'draft' => $draft,
            'start' => $slot['start'],
            'end' => $slot['end'],
            'table' => $table,
            'package' => $package,
            'lines' => array_merge($lines, $addonLines),
            'itemsTotal' => $itemsTotal,
            'addonsTotal' => $addonsTotal,
            'packagePrice' => $packagePrice,
            'total' => $total,
            'methods' => ReservationService::PAYMENT_METHODS,
        ]);
    }

    protected function showGroupSummary(array $draft): View|RedirectResponse
    {
        if (empty($draft['preferred_area_id']) || empty($draft['name']) || empty($draft['phone']) || empty($draft['date'])) {
            $target = empty($draft['date']) ? 1 : (empty($draft['preferred_area_id']) ? 4 : 5);

            return redirect()->route('reservation.step', ['step' => $target]);
        }

        $slot = $this->bookings->buildSlot($draft['date'], $draft['start_time'], (int) $draft['duration']);
        $guests = (int) $draft['guests'];
        $package = ! empty($draft['package_id']) ? Package::with('addons')->find($draft['package_id']) : null;
        if (! empty($draft['package_id']) && (! $package || ! $package->is_active)) {
            return redirect()->route('reservation.step', ['step' => 2])
                ->withErrors(['package_id' => 'The selected package is no longer available.']);
        }
        $area = Area::find($draft['preferred_area_id']);
        if (! $area || ! $area->is_active) {
            return redirect()->route('reservation.step', ['step' => 4])
                ->withErrors(['preferred_area_id' => 'Please choose a preferred area again.']);
        }

        $lines = [];
        $itemsTotal = 0.0;
        foreach ((array) ($draft['items'] ?? []) as $menuId => $qty) {
            $menu = Menu::find((int) $menuId);
            if (! $menu || ! $menu->is_active || ! $menu->is_available) {
                return redirect()->route('reservation.step', ['step' => 3])
                    ->withErrors(['items' => 'A selected dish is no longer available.']);
            }
            $line = round((float) $menu->price * (int) $qty, 2);
            $itemsTotal += $line;
            $lines[] = ['name' => $menu->name, 'qty' => (int) $qty, 'unit' => (float) $menu->price, 'line' => $line, 'photo' => $menu->photo_path];
        }

        $analysis = $this->groups->analyze($guests, $package, (bool) ($draft['group_requested'] ?? false));

        $extraLines = [];
        $extraItemsTotal = 0.0;
        foreach ((array) ($draft['extra_items'] ?? []) as $menuId => $qty) {
            $menu = Menu::find((int) $menuId);
            if (! $menu || ! $menu->is_active || ! $menu->is_available) {
                return redirect()->route('reservation.step', ['step' => 3])
                    ->withErrors(['extra_items' => 'A selected extra dish is no longer available.']);
            }
            $line = round((float) $menu->price * (int) $qty, 2);
            $extraItemsTotal += $line;
            $extraLines[] = ['name' => $menu->name.' (tamu tambahan)', 'qty' => (int) $qty, 'unit' => (float) $menu->price, 'line' => $line, 'photo' => $menu->photo_path];
        }
        $extraMode = $draft['extra_mode'] ?? null;

        $quote = $this->groups->priceQuote($package, $guests, $itemsTotal, array_map('intval', (array) ($draft['addons'] ?? [])), $extraMode, $extraItemsTotal, $analysis['additional_guests'] ?? 0);

        return view('reservation.steps.step6-group', [
            'draft' => $draft,
            'start' => $slot['start'],
            'end' => $slot['end'],
            'area' => $area,
            'package' => $package,
            'analysis' => $analysis,
            'extraLines' => $extraLines,
            'extraMode' => $extraMode,
            'extraItemsTotal' => $extraItemsTotal,
            'lines' => array_merge($lines, $extraLines, array_map(
                fn ($a) => ['name' => $a['name'].' (add-on)', 'qty' => 1, 'unit' => $a['price'], 'line' => $a['price'], 'photo' => null],
                $quote['addons']
            )),
            'quote' => $quote,
            'methods' => ReservationService::PAYMENT_METHODS,
        ]);
    }

    protected function redirectForBookingError(Request $request, ValidationException $e): RedirectResponse
    {
        $keys = array_keys($e->errors());
        $step = 6;
        if (in_array('table', $keys, true) || in_array('table_id', $keys, true)) {
            $step = 4;
            $draft = $request->session()->get('reservation.draft', []);
            unset($draft['table_id']);
            $request->session()->put('reservation.draft', $draft);
        } elseif (in_array('menu', $keys, true) || in_array('items', $keys, true) || in_array('extra_items', $keys, true) || in_array('extra_mode', $keys, true)) {
            $step = 3;
        } elseif (in_array('package', $keys, true) || in_array('package_id', $keys, true) || in_array('addons', $keys, true)) {
            $step = 2;
        } elseif (in_array('preferred_area', $keys, true) || in_array('preferred_area_id', $keys, true)) {
            $step = 4;
        } elseif (array_intersect(['date', 'guests', 'start_time', 'start', 'duration'], $keys)) {
            $step = 1;
        }

        return redirect()->route('reservation.step', ['step' => $step])->withErrors($e->errors());
    }

    protected function dropIneligiblePackage(array &$draft): void
    {
        if (empty($draft['package_id'])) {
            return;
        }
        $package = Package::find($draft['package_id']);
        // Over-maximum is allowed (group arrangement flow); only drop when
        // the package vanished, deactivated, or the party fell below minimum.
        if (! $package || ! $package->is_active || $draft['guests'] < $package->min_guests) {
            unset($draft['package_id']);
            $draft['addons'] = [];
        }
    }

    protected function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';
        if (strlen($digits) <= 5) {
            return str_repeat('•', strlen($digits));
        }

        return substr($phone, 0, 4).str_repeat('•', 4).substr($digits, -2);
    }
}
