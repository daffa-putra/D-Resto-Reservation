<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\GroupBookingService;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupBookingTest extends TestCase
{
    use RefreshDatabase;

    private function slot(int $daysAhead = 9): array
    {
        return [
            'date' => now('Asia/Kuala_Lumpur')->addDays($daysAhead)->format('Y-m-d'),
            'start_time' => '19:00', 'duration' => 120, 'guests' => 50,
        ];
    }

    public function test_analysis_computes_additional_seats_for_birthday_50(): void
    {
        $this->seed();
        $birthday = Package::where('name', 'Birthday Celebration')->firstOrFail();

        $analysis = app(GroupBookingService::class)->analyze(50, $birthday);

        $this->assertTrue($analysis['is_group']);
        $this->assertEquals(20, $analysis['package_included_guests']);
        $this->assertEquals(30, $analysis['additional_guests']);
        $this->assertTrue($analysis['needs_custom_seating']);
        $this->assertTrue($analysis['requires_admin_approval']);
    }

    public function test_over_max_package_allowed_and_flows_to_area_step(): void
    {
        $this->seed();
        $birthday = Package::where('name', 'Birthday Celebration')->firstOrFail();
        $addon = $birthday->addons()->where('name', 'Extra celebration cake (1 kg)')->firstOrFail();

        $this->post('/reservation/step/1', $this->slot())->assertRedirect('/reservation/step/2');
        // Over-max wajib konfirmasi eksplisit dulu.
        $this->post('/reservation/step/2', ['package_id' => $birthday->id, 'addons' => [$addon->id]])
            ->assertSessionHasErrors('package_id');
        $this->post('/reservation/step/2', ['package_id' => $birthday->id, 'addons' => [$addon->id], 'extra_confirm' => 1])
            ->assertRedirect('/reservation/step/3');
        $this->post('/reservation/step/3', ['items' => [], 'extra_mode' => 'same'])->assertRedirect('/reservation/step/4');

        $vip = Area::where('name', 'VIP')->firstOrFail();
        $response = $this->get('/reservation/step/4');
        $response->assertOk()->assertSee('preferred area', false);
        $this->assertStringNotContainsString('id="fp-canvas"', $response->getContent());

        $this->post('/reservation/step/4', [
            'preferred_area_id' => $vip->id,
            'seating_notes' => 'Keep family tables together, space for a cake',
            'occasion' => 'Birthday',
        ])->assertRedirect('/reservation/step/5');

        $this->post('/reservation/step/5', ['name' => 'Group Host', 'phone' => '+60123456789'])
            ->assertRedirect('/reservation/step/6');

        $summary = $this->get('/reservation/step/6');
        $summary->assertOk()->assertSee('Tamu tambahan', false)->assertSee('Extra celebration cake (1 kg)', false);

        $code = $this->app['session']->driver()->get('reservation.draft.idempotency_key');
        $res = $this->post('/reservation', ['payment_method' => 'pay_at_restaurant', 'idempotency_key' => $code]);
        $booking = Reservation::where('customer_phone', '+60123456789')->firstOrFail();
        $res->assertRedirect('/reservation/success/'.$booking->reservation_code);

        $this->assertEquals(8, strlen($booking->reservation_code));
        $this->assertEquals('group', $booking->booking_type);
        $this->assertNull($booking->restaurant_table_id);
        $this->assertEquals('pending', $booking->reservation_status);
        $this->assertEquals('pending_review', $booking->arrangement_status);
        $this->assertEquals($vip->id, $booking->preferred_area_id);
        $this->assertEquals('Keep family tables together, space for a cake', $booking->seating_notes);
        $this->assertEquals('Birthday', $booking->occasion);
        // Birthday policy = per_guest 89: base 459 + Extra celebration cake 120 + 30x89 surcharge, nothing hidden.
        $this->assertEquals(3249.00, (float) $booking->total_amount);
        $this->assertEquals('Extra celebration cake (1 kg)', $booking->package_snapshot['addons'][0]['name']);
        $this->assertEquals(30, $booking->package_snapshot['additional_guests']);
        $this->assertEquals(2670.00, (float) $booking->package_snapshot['surcharge']);

        $this->get('/reservation/success/'.$booking->reservation_code)
            ->assertSee('Group request received');
    }

    public function test_standard_small_booking_still_uses_table_flow(): void
    {
        $this->seed();
        $this->post('/reservation/step/1', [
            'date' => now('Asia/Kuala_Lumpur')->addDays(9)->format('Y-m-d'),
            'start_time' => '19:00', 'duration' => 120, 'guests' => 2,
        ]);
        $this->post('/reservation/step/2', ['package_id' => '']);
        $menu = \App\Models\Menu::firstOrFail();
        $this->post('/reservation/step/3', ['items' => [$menu->id => 1]]);

        $response = $this->get('/reservation/step/4');
        $response->assertOk()->assertSee('Choose your table')->assertDontSee('preferred area');
    }

    public function test_explicit_group_flag_without_overflow(): void
    {
        $this->seed();
        $analysis = app(GroupBookingService::class)->analyze(4, null, true);

        $this->assertTrue($analysis['is_group']);
        $this->assertEquals('explicit', $analysis['reason']);
        $this->assertNull($analysis['package_included_guests']);
    }

    public function test_per_guest_flat_and_quotation_pricing(): void
    {
        $this->seed();
        $svc = app(GroupBookingService::class);

        // Graduation: base 499, max 15, extra 85 -> 35 guests = 20 over x 85 = 1700.
        $grad = Package::where('name', 'Graduation Celebration')->firstOrFail();
        $q = $svc->priceQuote($grad, 35, 0.0, []);
        $this->assertEquals(1700.00, $q['surcharge']);
        $this->assertEquals(2199.00, $q['total']);
        $this->assertFalse($q['is_estimate']);

        // Corporate: base 2999, max 60 -> 55 guests inside range, no surcharge.
        $corp = Package::where('name', 'Corporate Dinner')->firstOrFail();
        $q2 = $svc->priceQuote($corp, 55, 0.0, []);
        $this->assertEquals(0.00, $q2['surcharge']);
        $this->assertEquals(2999.00, $q2['total']);

        // Wedding: base 8999, max 100, extra 105 -> 120 guests = 20 over x 105 = 2100.
        $wed = Package::where('name', 'Wedding Reception')->firstOrFail();
        $q3 = $svc->priceQuote($wed, 120, 0.0, []);
        $this->assertFalse($q3['is_estimate']);
        $this->assertEquals(2100.00, $q3['surcharge']);
        $this->assertEquals(11099.00, $q3['total']);
    }

    public function test_group_totals_come_from_database_not_browser(): void
    {
        $this->seed();
        $table = RestaurantTable::where('table_number', 'T6')->firstOrFail();
        $grad = Package::where('name', 'Graduation Celebration')->firstOrFail();

        $booking = app(ReservationService::class)->create([
            'date' => now('Asia/Kuala_Lumpur')->addDays(9)->format('Y-m-d'), 'start_time' => '19:00', 'duration' => 120,
            'guests' => 35, 'package_id' => $grad->id, 'items' => [], 'addons' => [],
            'table_id' => null, 'booking_type' => 'group', 'preferred_area_id' => $table->area_id,
            'seating_notes' => null, 'occasion' => null,
            'name' => 'Quote Guest', 'phone' => '+61'.random_int(10000000, 99999999),
            'email' => null, 'special_request' => null, 'payment_method' => 'pay_at_restaurant',
            'total_amount' => '1.00', // smuggled — must be ignored
        ], 'grp-quote-'.uniqid());

        $this->assertEquals(2199.00, (float) $booking->total_amount);
        $this->assertEquals(35, $booking->guest_count);
        $this->assertNull($booking->restaurant_table_id);
    }

    public function test_tracking_shows_group_status_honestly(): void
    {
        $this->seed();
        $table = RestaurantTable::where('table_number', 'T6')->firstOrFail();
        $phone = '+61'.random_int(10000000, 99999999);
        $booking = app(ReservationService::class)->create([
            'date' => now('Asia/Kuala_Lumpur')->addDays(9)->format('Y-m-d'), 'start_time' => '19:00', 'duration' => 120,
            'guests' => 50, 'package_id' => null, 'items' => [],
            'table_id' => null, 'booking_type' => 'group', 'preferred_area_id' => $table->area_id,
            'seating_notes' => null, 'occasion' => null,
            'name' => 'Track Guest', 'phone' => $phone,
            'email' => null, 'special_request' => null, 'payment_method' => 'pay_at_restaurant',
        ], 'grp-track-'.uniqid());

        $this->post('/reservation/check', ['code' => $booking->reservation_code, 'phone' => $phone])
            ->assertOk()
            ->assertSee('Pending Review', false)
            ->assertSee('confirmed only after we approve it', false);
    }
}
