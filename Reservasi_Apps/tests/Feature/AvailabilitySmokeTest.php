<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\AvailabilityService;
use App\Services\ReservationCodeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilitySmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_overlapping_reservation_blocks_table_but_adjacent_slot_allowed(): void
    {
        $area = Area::create(['name' => 'Indoor', 'display_order' => 1]);
        $table = RestaurantTable::create([
            'table_number' => 'T99', 'area_id' => $area->id, 'capacity' => 4,
            'x_pos' => 0, 'y_pos' => 0, 'operational_status' => 'available',
        ]);

        $day = Carbon::now('Asia/Kuala_Lumpur')->addDays(2)->startOfDay();
        Reservation::create([
            'reservation_code' => (new ReservationCodeService)->generate(),
            'customer_name' => 'A', 'customer_phone' => '+60110000001',
            'guest_count' => 2, 'reservation_date' => $day->toDateString(),
            'start_at' => $day->copy()->setTime(19, 0),
            'end_at' => $day->copy()->setTime(21, 0),
            'restaurant_table_id' => $table->id,
            'reservation_status' => 'confirmed', 'payment_status' => 'unpaid',
            'subtotal' => 0, 'total_amount' => 0,
        ]);

        $svc = new AvailabilityService;

        // Overlap 20:00-22:00 → blocked
        $blocked = $svc->availableTables($day->copy()->setTime(20, 0), $day->copy()->setTime(22, 0), 2);
        $this->assertFalse($blocked->contains('id', $table->id));

        // Adjacent 21:00-23:00 → allowed
        $allowed = $svc->availableTables($day->copy()->setTime(21, 0), $day->copy()->setTime(23, 0), 2);
        $this->assertTrue($allowed->contains('id', $table->id));
    }

    public function test_maintenance_and_capacity_excluded(): void
    {
        $area = Area::create(['name' => 'VIP', 'display_order' => 3]);
        $small = RestaurantTable::create([
            'table_number' => 'S1', 'area_id' => $area->id, 'capacity' => 2,
            'x_pos' => 0, 'y_pos' => 0, 'operational_status' => 'available',
        ]);
        $maint = RestaurantTable::create([
            'table_number' => 'M1', 'area_id' => $area->id, 'capacity' => 10,
            'x_pos' => 10, 'y_pos' => 10, 'operational_status' => 'maintenance',
        ]);

        $day = Carbon::now('Asia/Kuala_Lumpur')->addDays(2)->startOfDay();
        $svc = new AvailabilityService;
        $result = $svc->availableTables($day->copy()->setTime(19, 0), $day->copy()->setTime(21, 0), 4);

        $this->assertFalse($result->contains('id', $small->id), 'Capacity must be enforced');
        $this->assertFalse($result->contains('id', $maint->id), 'Maintenance must block booking');
    }
}
