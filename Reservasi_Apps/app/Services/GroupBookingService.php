<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Package;
use App\Models\PackageAddon;
use App\Models\RestaurantTable;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class GroupBookingService
{
    public function __construct(protected AvailabilityService $availability) {}

    /**
     * Largest party a single bookable table can seat right now
     * (ignores time-specific reservations — indicative only).
     */
    public function largestTableCapacity(): int
    {
        return (int) RestaurantTable::where('is_active', true)
            ->where('operational_status', 'available')
            ->max('capacity');
    }

    /**
     * @return array{is_group: bool, package_included_guests: ?int, additional_guests: int, needs_custom_seating: bool, requires_admin_approval: bool, reason: ?string}
     */
    public function analyze(int $guests, ?Package $package, bool $explicitFlag = false): array
    {
        $largest = $this->largestTableCapacity();
        $overTable = $guests > $largest;
        $overPackage = $package && $guests > $package->max_guests;

        $isGroup = $explicitFlag || $overTable || $overPackage;

        $included = $package?->max_guests;
        $baseline = $included ?? $largest;

        return [
            'is_group' => $isGroup,
            'package_included_guests' => $included,
            'additional_guests' => $isGroup ? max(0, $guests - $baseline) : 0,
            'needs_custom_seating' => $isGroup,
            'requires_admin_approval' => $isGroup,
            'reason' => ! $isGroup ? null : ($explicitFlag ? 'explicit' : ($overTable ? 'exceeds_table' : 'exceeds_package')),
        ];
    }

    /**
     * Per-area seat estimates for a slot. Indicative only — admin allocates.
     *
     * @return Collection<int, array{id: int, name: string, description: ?string, photo: ?string, tables: int, total_seats: int, free_seats: int, verdict: string}>
     */
    public function candidateAreas(Carbon $start, Carbon $end, int $guests): Collection
    {
        return Area::with(['tables' => fn ($q) => $q->where('is_active', true)->orderBy('capacity')])
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->map(function (Area $area) use ($start, $end, $guests) {
                $bookable = $area->tables->where('operational_status', 'available')->values();
                $total = $bookable->sum('capacity');
                // A table contributes if it is free for the slot at all (guests=1 probe:
                // capacity fitting is the admin's allocation job, not the estimate's).
                $free = $bookable->filter(
                    fn ($t) => $this->availability->checkTable($t->id, $start, $end, 1)['eligible']
                )->sum('capacity');

                $verdict = 'unavailable';
                if ($bookable->isNotEmpty()) {
                    $verdict = $free >= $guests ? 'fits' : 'insufficient';
                }

                return [
                    'id' => $area->id,
                    'name' => $area->name,
                    'description' => $area->description,
                    'photo' => $area->photo_path,
                    'tables' => $bookable->count(),
                    'total_seats' => $total,
                    'free_seats' => $free,
                    'verdict' => $verdict,
                ];
            });
    }

    /**
     * Server-side group price quote from DB values.
     *
     * @param  list<int>  $addonIds
     * @return array{lines: list<array{label: string, amount: float}>, surcharge_label: ?string, surcharge: float, total: float, is_estimate: bool, note: string, addons: list<array{id: int, name: string, price: float}>}
     */
    public function priceQuote(?Package $package, int $guests, float $itemsTotal, array $addonIds = [], ?string $extraMode = null, float $extraItemsTotal = 0.0, int $extraGuests = 0): array
    {
        $lines = [];
        $addons = [];
        $addonsTotal = 0.0;

        if ($package) {
            $lines[] = ['label' => "{$package->name} (base, up to {$package->max_guests} guests)", 'amount' => round((float) $package->price, 2)];

            $validAddons = PackageAddon::where('package_id', $package->id)
                ->whereIn('id', $addonIds)->where('is_active', true)->get();
            foreach ($validAddons as $addon) {
                $addons[] = ['id' => $addon->id, 'name' => $addon->name, 'price' => round((float) $addon->price, 2)];
                $addonsTotal += (float) $addon->price;
            }
            if ($addonsTotal > 0) {
                $lines[] = ['label' => 'Package add-ons ('.count($addons).')', 'amount' => round($addonsTotal, 2)];
            }
        }

        if ($itemsTotal > 0) {
            $lines[] = ['label' => 'Additional dishes', 'amount' => round($itemsTotal, 2)];
        }

        $surcharge = 0.0;
        $surchargeLabel = null;
        $isEstimate = false;
        $note = 'No additional setup charge configured. Any extra seating/setup charges, if any, will be confirmed by the restaurant.';

        if ($package && $guests > $package->max_guests) {
            $extra = $guests - $package->max_guests;
            // Jika customer pilih menu berbeda untuk tamu tambahan, surcharge
            // policy TIDAK dipakai — yang dipakai adalah total menu extra.
            if ($extraMode === 'custom') {
                if ($extraItemsTotal > 0) {
                    $lines[] = ['label' => "Menu tamu tambahan ({$extra} orang, pilihan berbeda)", 'amount' => round($extraItemsTotal, 2)];
                }
                $note = 'Tamu tambahan memakai menu pilihan sendiri (dihitung dari harga menu).';
            } else {
                // Default / 'same': samakan menu paket, biaya ikut pricing_policy.
                switch ($package->pricing_policy) {
                    case Package::PRICING_PER_GUEST:
                        $fee = (float) ($package->extra_guest_price ?? 0);
                        $surcharge = round($extra * $fee, 2);
                        $surchargeLabel = "Tamu tambahan — menu sama paket ({$extra} × RM ".number_format($fee, 2).')';
                        $note = 'Tamu tambahan disamakan menu paket — biaya per tamu ikut policy paket.';
                        break;
                    case Package::PRICING_FLAT_SETUP:
                        $surcharge = round((float) ($package->setup_fee ?? 0), 2);
                        $surchargeLabel = 'Biaya setup grup (flat, sekali bayar)';
                        $note = 'Satu biaya setup flat mencakup seluruh grup.';
                        break;
                    case Package::PRICING_QUOTATION:
                        $isEstimate = true;
                        $note = 'Perlu quotation khusus — total di bawah adalah estimasi menunggu konfirmasi restoran.';
                        break;
                    default:
                        $note = 'Biaya kursi/setup tambahan, jika ada, akan dikonfirmasi restoran.';
                }
                if ($surcharge > 0) {
                    $lines[] = ['label' => $surchargeLabel, 'amount' => $surcharge];
                }
            }
        }

        $total = round((float) ($package?->price ?? 0) + $addonsTotal + $itemsTotal + $extraItemsTotal + $surcharge, 2);

        return [
            'lines' => $lines, 'surcharge_label' => $surchargeLabel, 'surcharge' => $surcharge,
            'total' => $total, 'is_estimate' => $isEstimate, 'note' => $note, 'addons' => $addons,
        ];
    }

    /**
     * Validate addon IDs against the chosen package (active + belonging).
     *
     * @param  list<int>  $addonIds
     */
    public function resolveAddons(?Package $package, array $addonIds): array
    {
        if (empty($addonIds)) {
            return [];
        }
        if (! $package) {
            throw ValidationException::withMessages(['addons' => 'Add-ons require a package.']);
        }
        $valid = PackageAddon::where('package_id', $package->id)
            ->whereIn('id', $addonIds)->where('is_active', true)->pluck('id')->all();
        $invalid = array_diff(array_map('intval', $addonIds), $valid);
        if (! empty($invalid)) {
            throw ValidationException::withMessages(['addons' => 'A selected add-on is not available for this package.']);
        }

        return $valid;
    }
}
