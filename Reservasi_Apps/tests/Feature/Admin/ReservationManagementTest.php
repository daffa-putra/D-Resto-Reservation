<?php

namespace Tests\Feature\Admin;

use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function slot(int $daysAhead = 9): array
    {
        return [
            'date' => now('Asia/Kuala_Lumpur')->addDays($daysAhead)->format('Y-m-d'),
            'start_time' => '19:00',
            'duration' => 120,
            'guests' => 2,
        ];
    }

    private function makeBooking(array $overrides = []): Reservation
    {
        $this->seed();
        $slot = array_merge($this->slot(), $overrides);
        $table = RestaurantTable::where('table_number', $overrides['table'] ?? 'T1')->firstOrFail();

        return app(ReservationService::class)->create([
            'date' => $slot['date'], 'start_time' => $slot['start_time'], 'duration' => $slot['duration'],
            'guests' => $slot['guests'], 'package_id' => null, 'items' => [],
            'table_id' => $table->id, 'name' => 'Admin Test', 'phone' => '+61'.random_int(10000000, 99999999),
            'email' => null, 'special_request' => null, 'payment_method' => 'pay_at_restaurant',
        ], 'adm-'.uniqid());
    }

    public function test_dashboard_counts_and_lists_come_from_database(): void
    {
        $this->seed();
        $response = $this->actingAs($this->admin())->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Pending');
        // Demo seeds include a pending reservation.
        $this->assertGreaterThanOrEqual(1, Reservation::where('reservation_status', 'pending')->count());
    }

    public function test_list_supports_search_and_filters(): void
    {
        $booking = $this->makeBooking();

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/reservations')->assertOk()->assertSee($booking->reservation_code);
        $this->actingAs($admin)->get('/admin/reservations?q='.substr($booking->reservation_code, 0, 4))->assertSee($booking->reservation_code);
        $this->actingAs($admin)->get('/admin/reservations?status=confirmed')->assertDontSee($booking->reservation_code);
        $this->actingAs($admin)->get('/admin/reservations?payment=unpaid')->assertSee($booking->reservation_code);
        $this->actingAs($admin)->get('/admin/reservations?date='.$booking->reservation_date->format('Y-m-d'))->assertSee($booking->reservation_code);
    }

    public function test_valid_status_transitions_and_invalid_rejected(): void
    {
        $booking = $this->makeBooking();
        $admin = $this->admin();

        // pending -> completed is NOT a valid direct transition.
        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/status", ['to' => 'completed'])
            ->assertSessionHasErrors('reservation_status');
        $this->assertEquals('pending', $booking->fresh()->reservation_status);

        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/status", ['to' => 'confirmed'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals('confirmed', $booking->fresh()->reservation_status);

        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/status", ['to' => 'completed'])
            ->assertSessionHasNoErrors();
        $this->assertEquals('completed', $booking->fresh()->reservation_status);

        // Terminal: completed -> cancelled rejected.
        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/status", ['to' => 'cancelled'])
            ->assertSessionHasErrors('reservation_status');
    }

    public function test_edit_duration_table_and_contact_with_revalidation(): void
    {
        $booking = $this->makeBooking();
        $admin = $this->admin();
        $t5 = RestaurantTable::where('table_number', 'T5')->firstOrFail();

        $payload = [
            'date' => $booking->reservation_date->format('Y-m-d'),
            'start_time' => '19:00', 'duration' => 180, 'guests' => 4,
            'table_id' => $t5->id, 'name' => 'Renamed Guest', 'phone' => '+60111111111',
            'email' => null, 'special_request' => null,
        ];

        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}", $payload)
            ->assertRedirect()->assertSessionHasNoErrors();

        $fresh = $booking->fresh();
        $this->assertEquals(180, $fresh->start_at->diffInMinutes($fresh->end_at));
        $this->assertEquals($t5->id, $fresh->restaurant_table_id);
        $this->assertEquals('Renamed Guest', $fresh->customer_name);
        // Snapshots frozen.
        $this->assertEquals((float) $booking->total_amount, (float) $fresh->total_amount);
    }

    public function test_edit_rejects_overlapping_small_and_maintenance_tables(): void
    {
        $a = $this->makeBooking(['table' => 'T1']);
        $b = $this->makeBooking(['table' => 'T2']);
        $admin = $this->admin();

        $base = [
            'date' => $a->reservation_date->format('Y-m-d'),
            'start_time' => '19:00', 'duration' => 120, 'guests' => 2,
            'name' => 'X', 'phone' => '+60111111111', 'email' => null, 'special_request' => null,
        ];

        // Move B onto A's table/time → overlap rejected.
        $t1 = RestaurantTable::where('table_number', 'T1')->firstOrFail();
        $this->actingAs($admin)->patch("/admin/reservations/{$b->id}", $base + ['table_id' => $t1->id])
            ->assertSessionHasErrors('table');

        // Capacity violation.
        $this->actingAs($admin)->patch("/admin/reservations/{$b->id}", $base + ['table_id' => $t1->id, 'guests' => 6])
            ->assertSessionHasErrors();

        // Maintenance table.
        $v3 = RestaurantTable::where('table_number', 'V3')->firstOrFail();
        $this->assertEquals('maintenance', $v3->operational_status);
        $this->actingAs($admin)->patch("/admin/reservations/{$b->id}", $base + ['table_id' => $v3->id])
            ->assertSessionHasErrors('table');

        // Own slot excluded: re-saving A unchanged succeeds.
        $this->actingAs($admin)->patch("/admin/reservations/{$a->id}", $base + ['table_id' => $t1->id])
            ->assertSessionHasNoErrors();
    }

    public function test_edit_terminal_reservation_rejected(): void
    {
        $booking = $this->makeBooking();
        $booking->update(['reservation_status' => 'completed']);

        $this->actingAs($this->admin())->get("/admin/reservations/{$booking->id}/edit")
            ->assertRedirect("/admin/reservations/{$booking->id}");
    }

    public function test_payment_recording_and_cancelled_frozen(): void
    {
        $booking = $this->makeBooking();
        $admin = $this->admin();

        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/payment", [
            'payment_status' => 'paid', 'payment_method' => 'pay_at_restaurant', 'payment_reference' => 'RCPT-1',
        ])->assertSessionHasNoErrors();

        $fresh = $booking->fresh();
        $this->assertEquals('paid', $fresh->payment_status);
        $this->assertNotNull($fresh->paid_at);
        $this->assertEquals('RCPT-1', $fresh->payment_reference);

        // Correction back to unpaid clears the stamp.
        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/payment", [
            'payment_status' => 'unpaid', 'payment_method' => null, 'payment_reference' => null,
        ])->assertSessionHasNoErrors();
        $this->assertNull($booking->fresh()->paid_at);

        // Cancelled reservations are frozen.
        $booking->update(['reservation_status' => 'cancelled']);
        $this->actingAs($admin)->patch("/admin/reservations/{$booking->id}/payment", [
            'payment_status' => 'paid',
        ])->assertSessionHasErrors('payment_status');
    }

    public function test_bank_transfer_selection_does_not_mean_paid(): void
    {
        $this->seed();
        $slot = $this->slot();
        $table = RestaurantTable::where('table_number', 'T4')->firstOrFail();

        $reservation = app(ReservationService::class)->create([
            'date' => $slot['date'], 'start_time' => $slot['start_time'], 'duration' => $slot['duration'],
            'guests' => 2, 'package_id' => null, 'items' => [], 'table_id' => $table->id,
            'name' => 'Transfer Guest', 'phone' => '+61'.random_int(10000000, 99999999),
            'email' => null, 'special_request' => null, 'payment_method' => 'bank_transfer_manual',
        ], 'adm-transfer-'.uniqid());

        $this->assertEquals('pending_verification', $reservation->payment_status);
        $this->assertNotEquals('paid', $reservation->payment_status);

        // Only explicit staff verification marks paid.
        $this->actingAs($this->admin())->patch("/admin/reservations/{$reservation->id}/payment", [
            'payment_status' => 'paid', 'payment_method' => 'bank_transfer_manual', 'payment_reference' => 'TRF-99',
        ])->assertSessionHasNoErrors();
        $this->assertEquals('paid', $reservation->fresh()->payment_status);
    }
}
