<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\ReservationTableAllocation;
use App\Models\RestaurantTable;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Table availability for a requested time interval.
 *
 * Overlap rule: existing_start < requested_end AND existing_end > requested_start.
 *
 * Blocking status policy:
 * - pending + confirmed BLOCK (a held table must not be double-booked,
 *   including reservations awaiting staff confirmation).
 * - completed + cancelled DO NOT block (table is free again).
 */
class AvailabilityService
{
    /** @var list<string> */
    public const BLOCKING_STATUSES = [
        Reservation::STATUS_PENDING,
        Reservation::STATUS_CONFIRMED,
    ];

    public function availableTables(Carbon $start, Carbon $end, int $guests): Collection
    {
        return RestaurantTable::with('area')
            ->where('is_active', true)
            ->where('operational_status', 'available')
            ->where('capacity', '>=', $guests)
            ->whereNotExists(function ($query) use ($start, $end) {
                $query->selectRaw('1')
                    ->from('reservations')
                    ->whereColumn('reservations.restaurant_table_id', 'restaurant_tables.id')
                    ->whereIn('reservations.reservation_status', self::BLOCKING_STATUSES)
                    ->where('reservations.start_at', '<', $end)
                    ->where('reservations.end_at', '>', $start);
            })
            ->whereNotExists(function ($query) use ($start, $end) {
                // Tables held by CONFIRMED group allocations also block.
                // Pending group requests hold nothing (review may fail).
                $query->selectRaw('1')
                    ->from('reservation_table_allocations as a')
                    ->join('reservations as r', 'r.id', '=', 'a.reservation_id')
                    ->whereColumn('a.restaurant_table_id', 'restaurant_tables.id')
                    ->where('r.reservation_status', Reservation::STATUS_CONFIRMED)
                    ->where('r.start_at', '<', $end)
                    ->where('r.end_at', '>', $start);
            })
            ->orderBy('capacity')
            ->get();
    }

    /**
     * Check one table, returning eligibility + machine-readable reason.
     * Used by the wizard (step 4) and re-validated at booking time.
     *
     * @param  int|null  $excludeReservationId  ignore this reservation (admin editing its own booking)
     * @return array{eligible: bool, reason: string}
     */
    public function checkTable(int $tableId, Carbon $start, Carbon $end, int $guests, ?int $excludeReservationId = null): array
    {
        $table = RestaurantTable::find($tableId);

        if (! $table || ! $table->is_active) {
            return ['eligible' => false, 'reason' => 'unavailable'];
        }

        if ($table->operational_status !== 'available') {
            return ['eligible' => false, 'reason' => 'maintenance'];
        }

        if ($table->capacity < $guests) {
            return ['eligible' => false, 'reason' => 'capacity'];
        }

        $blocked = Reservation::where('restaurant_table_id', $table->id)
            ->whereIn('reservation_status', self::BLOCKING_STATUSES)
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->when($excludeReservationId, fn ($query) => $query->where('id', '!=', $excludeReservationId))
            ->exists();

        if (! $blocked) {
            $blocked = ReservationTableAllocation::where('restaurant_table_id', $table->id)
                ->whereHas('reservation', function ($query) use ($start, $end, $excludeReservationId) {
                    $query->where('reservation_status', Reservation::STATUS_CONFIRMED)
                        ->where('start_at', '<', $end)
                        ->where('end_at', '>', $start)
                        ->when($excludeReservationId, fn ($q) => $q->where('id', '!=', $excludeReservationId));
                })
                ->exists();
        }

        if ($blocked) {
            return ['eligible' => false, 'reason' => 'reserved'];
        }

        return ['eligible' => true, 'reason' => 'available'];
    }
}
