<?php

namespace Tests\Feature\Admin;

use App\Models\Area;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GroupArrangementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function makeGroup(int $guests = 12, ?string $area = 'VIP'): Reservation
    {
        $this->seed();
        $areaRow = Area::where('name', $area)->firstOrFail();

        return app(ReservationService::class)->create([
            'date' => now('Asia/Kuala_Lumpur')->addDays(9)->format('Y-m-d'), 'start_time' => '19:00', 'duration' => 120,
            'guests' => $guests, 'package_id' => null, 'items' => [],
            'table_id' => null, 'booking_type' => 'group', 'preferred_area_id' => $areaRow->id,
            'seating_notes' => 'Test notes', 'occasion' => 'Birthday',
            'name' => 'Group Host', 'phone' => '+61'.random_int(10000000, 99999999),
            'email' => null, 'special_request' => null, 'payment_method' => 'pay_at_restaurant',
        ], 'adm-grp-'.uniqid());
    }

    public function test_list_filters_and_detail_show_group_panel(): void
    {
        $booking = $this->makeGroup();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/reservations?booking_type=group')
            ->assertOk()->assertSee($booking->reservation_code);
        $this->actingAs($admin)->get('/admin/reservations?booking_type=standard')
            ->assertDontSee($booking->reservation_code);
        $this->actingAs($admin)->get('/admin/reservations?arrangement=pending_review')
            ->assertSee($booking->reservation_code);
        $this->actingAs($admin)->get("/admin/reservations/{$booking->id}")
            ->assertOk()->assertSee('Seating arrangement')->assertSee('Test notes');
    }

    public function test_propose_and_confirm_with_enough_seats(): void
    {
        $booking = $this->makeGroup(12);
        $admin = $this->admin();
        $t5 = RestaurantTable::where('table_number', 'T5')->firstOrFail(); // 6
        $t6 = RestaurantTable::where('table_number', 'T6')->firstOrFail(); // 8

        $this->actingAs($admin)->post("/admin/reservations/{$booking->id}/allocation", [
            'tables' => [$t5->id, $t6->id], 'admin_notes' => 'VIP corner',
        ])->assertSessionHasNoErrors();

        $fresh = $booking->fresh();
        $this->assertEquals('arrangement_proposed', $fresh->arrangement_status);
        $this->assertEquals(2, $fresh->allocations()->count());
        $this->assertEquals('VIP corner', $fresh->admin_notes);

        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/arrangement", ['to' => 'confirmed'])
            ->assertSessionHasNoErrors();

        $done = $booking->fresh();
        $this->assertEquals('confirmed', $done->arrangement_status);
        $this->assertEquals('confirmed', $done->reservation_status);

        // Tables now blocked for overlapping standard bookings.
        $svc = app(ReservationService::class);
        $slot = $svc->buildSlot($done->reservation_date->format('Y-m-d'), '19:00', 120);
        $check = app(AvailabilityService::class)->checkTable($t5->id, $slot['start'], $slot['end'], 2);
        $this->assertFalse($check['eligible']);
        $this->assertEquals('reserved', $check['reason']);
    }

    public function test_confirm_insufficient_allocation_rejected(): void
    {
        // Real venue holds 48 bookable seats: 100 guests can never confirm.
        $booking = $this->makeGroup(100);
        $admin = $this->admin();
        $allIds = RestaurantTable::where('is_active', true)->where('operational_status', 'available')->pluck('id')->all();

        $this->actingAs($admin)->post("/admin/reservations/{$booking->id}/allocation", ['tables' => $allIds])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/arrangement", ['to' => 'confirmed'])
            ->assertSessionHasErrors('tables');

        $this->assertEquals('arrangement_proposed', $booking->fresh()->arrangement_status);
        $this->assertEquals('pending', $booking->fresh()->reservation_status);
    }

    public function test_maintenance_table_cannot_be_proposed(): void
    {
        $booking = $this->makeGroup();
        $v3 = RestaurantTable::where('table_number', 'V3')->firstOrFail();

        $this->actingAs($this->admin())->post("/admin/reservations/{$booking->id}/allocation", [
            'tables' => [$v3->id],
        ])->assertSessionHasErrors('tables');
    }

    public function test_pending_proposals_hold_nothing_but_confirm_protects(): void
    {
        $a = $this->makeGroup(12);
        // Second group must dodge A's slot tables; use same slot, other tables for setup.
        $b = $this->makeGroup(12);
        $admin = $this->admin();
        $t5 = RestaurantTable::where('table_number', 'T5')->firstOrFail();
        $t6 = RestaurantTable::where('table_number', 'T6')->firstOrFail();

        // Both proposals succeed: pending requests hold no tables.
        $this->actingAs($admin)->post("/admin/reservations/{$a->id}/allocation", ['tables' => [$t5->id, $t6->id]])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post("/admin/reservations/{$b->id}/allocation", ['tables' => [$t5->id, $t6->id]])
            ->assertSessionHasNoErrors();

        // First confirm wins; second is rejected (no double allocation).
        $this->actingAs($admin)->patch("/admin/reservations/{$a->id}/arrangement", ['to' => 'confirmed'])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch("/admin/reservations/{$b->id}/arrangement", ['to' => 'confirmed'])
            ->assertSessionHasErrors('tables');
        $this->assertEquals('arrangement_proposed', $b->fresh()->arrangement_status);
    }

    public function test_direct_status_confirm_bypass_blocked_and_reject_releases(): void
    {
        $booking = $this->makeGroup(12);
        $admin = $this->admin();

        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/status", ['to' => 'confirmed'])
            ->assertSessionHasErrors('reservation_status');

        // Reject cancels the request.
        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/arrangement", [
            'to' => 'rejected', 'admin_notes' => 'Venue fully booked',
        ])->assertSessionHasNoErrors();
        $fresh = $booking->fresh();
        $this->assertEquals('rejected', $fresh->arrangement_status);
        $this->assertEquals('cancelled', $fresh->reservation_status);
    }

    public function test_quotation_flow_stores_quote(): void
    {
        $booking = $this->makeGroup(50);
        $admin = $this->admin();

        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/arrangement", [
            'to' => 'quotation_pending', 'quoted_total' => 1999.00, 'admin_notes' => 'Custom quote sent',
        ])->assertSessionHasNoErrors();

        $fresh = $booking->fresh();
        $this->assertEquals('quotation_pending', $fresh->arrangement_status);
        $this->assertEquals(1999.00, (float) $fresh->quoted_total);

        // Invalid transition skipped: quotation -> confirmed directly is NOT allowed.
        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/arrangement", ['to' => 'confirmed'])
            ->assertSessionHasErrors('arrangement_status');
    }

    public function test_standard_booking_blocked_by_confirmed_allocation_and_released_on_cancel(): void
    {
        $group = $this->makeGroup(12);
        $admin = $this->admin();
        $t5 = RestaurantTable::where('table_number', 'T5')->firstOrFail();
        $t6 = RestaurantTable::where('table_number', 'T6')->firstOrFail();

        $this->actingAs($admin)->post("/admin/reservations/{$group->id}/allocation", ['tables' => [$t5->id, $t6->id]]);
        $this->actingAs($admin)->patch("/admin/reservations/{$group->id}/arrangement", ['to' => 'confirmed']);

        // Overlapping standard booking on T5 now fails at the service layer.
        $failed = false;
        try {
            app(ReservationService::class)->create([
                'date' => $group->reservation_date->format('Y-m-d'), 'start_time' => '19:00', 'duration' => 120,
                'guests' => 2, 'package_id' => null, 'items' => [], 'table_id' => $t5->id,
                'name' => 'Std', 'phone' => '+61'.random_int(10000000, 99999999),
                'email' => null, 'special_request' => null, 'payment_method' => 'pay_at_restaurant',
            ], 'adm-std-blocked-'.uniqid());
        } catch (ValidationException) {
            $failed = true;
        }
        $this->assertTrue($failed);

        // Cancelling the group releases the tables.
        $group->update(['reservation_status' => 'cancelled']);
        $svc = app(ReservationService::class);
        $slot = $svc->buildSlot($group->reservation_date->format('Y-m-d'), '19:00', 120);
        $check = app(AvailabilityService::class)->checkTable($t5->id, $slot['start'], $slot['end'], 2);
        $this->assertTrue($check['eligible']);
    }
}
