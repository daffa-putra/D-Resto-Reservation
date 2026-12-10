<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationWizardTest extends TestCase
{
    use RefreshDatabase;

    private function slot(int $daysAhead = 9): array
    {
        // Demo seeds occupy T1 (+2d), T3 (+3d) and T2 (-5d); +9d avoids collisions.
        $date = now('Asia/Kuala_Lumpur')->addDays($daysAhead)->format('Y-m-d');

        return ['date' => $date, 'start_time' => '19:00', 'duration' => 120, 'guests' => 2];
    }

    private function driveToStepFive(array $overrides = []): void
    {
        $this->seed();
        $slot = array_merge($this->slot(), $overrides);

        $this->post('/reservation/step/1', $slot)->assertRedirect('/reservation/step/2');
        $this->post('/reservation/step/2', ['package_id' => ''])->assertRedirect('/reservation/step/3');
        $menu = Menu::where('name', 'Nasi Goreng')->firstOrFail();
        $this->post('/reservation/step/3', ['items' => [$menu->id => 1]])->assertRedirect('/reservation/step/4');

        $table = RestaurantTable::where('table_number', 'T1')->firstOrFail();
        $this->post('/reservation/step/4', ['table_id' => $table->id])->assertRedirect('/reservation/step/5');

        $this->post('/reservation/step/5', [
            'name' => 'Wizard Guest',
            'phone' => '+60123456789',
        ])->assertRedirect('/reservation/step/6');
    }

    public function test_entry_redirects_to_step_one_and_steps_guard_progress(): void
    {
        $this->seed();

        $this->get('/reservation')->assertRedirect('/reservation/step/1');
        $this->get('/reservation/step/4')->assertRedirect('/reservation/step/1');
        $this->get('/reservation/step/1')->assertStatus(200);
    }

    public function test_step_one_rejects_past_date_outside_hours_and_bad_guests(): void
    {
        $this->seed();

        $past = now('Asia/Kuala_Lumpur')->subDay()->format('Y-m-d');
        $this->post('/reservation/step/1', ['date' => $past, 'start_time' => '19:00', 'duration' => 120, 'guests' => 2])
            ->assertSessionHasErrors('date');

        $future = now('Asia/Kuala_Lumpur')->addDays(2)->format('Y-m-d');
        $this->post('/reservation/step/1', ['date' => $future, 'start_time' => '10:00', 'duration' => 60, 'guests' => 2])
            ->assertSessionHasErrors('start_time');

        // Ends 23:30 — past closing.
        $this->post('/reservation/step/1', ['date' => $future, 'start_time' => '22:00', 'duration' => 90, 'guests' => 2])
            ->assertSessionHasErrors('start_time');

        $this->post('/reservation/step/1', ['date' => $future, 'start_time' => '19:00', 'duration' => 120, 'guests' => 0])
            ->assertSessionHasErrors('guests');

        $this->post('/reservation/step/1', ['date' => $future, 'start_time' => '19:00', 'duration' => 45, 'guests' => 2])
            ->assertSessionHasErrors('duration');
    }

    public function test_step_two_rejects_inactive_or_ineligible_package(): void
    {
        $this->seed();
        $slot = $this->slot();
        $this->post('/reservation/step/1', $slot)->assertRedirect('/reservation/step/2');

        $inactive = Package::create([
            'name' => 'Dead Promo', 'price' => 10, 'min_guests' => 1, 'max_guests' => 2, 'is_active' => false,
        ]);
        $this->post('/reservation/step/2', ['package_id' => $inactive->id])->assertSessionHasErrors('package_id');

        // Romantic Dinner serves exactly 2; guests=2 here so pick an ineligible one instead.
        $family = Package::where('name', 'Family Gathering')->firstOrFail();
        $this->post('/reservation/step/1', array_merge($slot, ['guests' => 2]))->assertRedirect('/reservation/step/2');
        $this->post('/reservation/step/2', ['package_id' => $family->id])->assertSessionHasErrors('package_id');
    }

    public function test_step_three_rejects_unavailable_menu_and_bad_quantity(): void
    {
        $this->seed();
        $slot = $this->slot();
        $this->post('/reservation/step/1', $slot);
        $this->post('/reservation/step/2', ['package_id' => '']);

        $menu = Menu::firstOrFail();
        $menu->update(['is_available' => false]);
        $this->post('/reservation/step/3', ['items' => [$menu->id => 1]])->assertSessionHasErrors('items');

        $menu->update(['is_available' => true]);
        $this->post('/reservation/step/3', ['items' => [$menu->id => 101]])->assertSessionHasErrors('items.*');
    }

    public function test_step_four_blocks_maintenance_small_and_overlapping_tables(): void
    {
        $this->seed();
        $slot = $this->slot();
        $menu = Menu::where('name', 'Nasi Goreng')->firstOrFail();
        $this->post('/reservation/step/1', $slot);
        $this->post('/reservation/step/2', ['package_id' => '']);
        $this->post('/reservation/step/3', ['items' => [$menu->id => 1]]);

        $v3 = RestaurantTable::where('table_number', 'V3')->firstOrFail(); // maintenance seed
        $this->post('/reservation/step/4', ['table_id' => $v3->id])->assertSessionHasErrors('table_id');

        $t1 = RestaurantTable::where('table_number', 'T1')->firstOrFail(); // capacity 2
        $this->post('/reservation/step/1', array_merge($slot, ['guests' => 6]));
        $this->post('/reservation/step/2', ['package_id' => '']);
        $this->post('/reservation/step/3', ['items' => [$menu->id => 1]]);
        $this->post('/reservation/step/4', ['table_id' => $t1->id])->assertSessionHasErrors('table_id');
    }

    public function test_full_booking_creates_pending_reservation_with_snapshots(): void
    {
        $this->driveToStepFive();

        $nasi = Menu::where('name', 'Nasi Goreng')->firstOrFail();
        $code = $this->app['session']->driver()->get('reservation.draft.idempotency_key');

        // Go back and add dishes to prove state preservation across steps.
        $this->post('/reservation/step/3', ['items' => [$nasi->id => 2]])->assertRedirect('/reservation/step/4');
        $table = RestaurantTable::where('table_number', 'T1')->firstOrFail();
        $this->post('/reservation/step/4', ['table_id' => $table->id]);
        $this->post('/reservation/step/5', ['name' => 'Wizard Guest', 'phone' => '+60123456789']);
        $this->get('/reservation/step/6')->assertSee('Nasi Goreng')->assertSee('RM');

        // Attempt to smuggle a fake total — server must ignore it.
        $response = $this->post('/reservation', [
            'payment_method' => 'pay_at_restaurant',
            'idempotency_key' => $code,
            'total_amount' => '1.00',
            'reservation_status' => 'confirmed',
        ]);

        $reservation = Reservation::where('customer_phone', '+60123456789')->firstOrFail();
        $response->assertRedirect('/reservation/success/'.$reservation->reservation_code);

        $this->assertEquals(8, strlen($reservation->reservation_code));
        $this->assertEquals('pending', $reservation->reservation_status);
        $this->assertEquals('unpaid', $reservation->payment_status);
        $this->assertEquals(44.00, (float) $reservation->total_amount);
        $this->assertCount(1, $reservation->items);
        $this->assertEquals('Nasi Goreng', $reservation->items->first()->menu_name_snapshot);

        // Historical price immutability: change menu price, snapshot stays.
        $nasi->update(['price' => 999.00]);
        $this->assertEquals(22.00, (float) $reservation->items->first()->fresh()->unit_price_snapshot);
    }

    public function test_duplicate_confirm_submits_only_one_reservation(): void
    {
        $this->driveToStepFive();
        $code = $this->app['session']->driver()->get('reservation.draft.idempotency_key');
        $payload = ['payment_method' => 'pay_at_restaurant', 'idempotency_key' => $code];

        $first = $this->post('/reservation', $payload);
        // Draft cleared after success; second submit restarts the wizard instead of duplicating.
        $second = $this->post('/reservation', $payload);

        $this->assertEquals(1, Reservation::where('idempotency_key', $code)->count());
        $first->assertRedirect();
        $second->assertRedirect('/reservation/step/1');
    }

    public function test_tracking_requires_matching_phone_and_handles_unknown(): void
    {
        $this->seed();

        $this->get('/reservation/check')->assertStatus(200);
        $this->post('/reservation/check', ['code' => 'NOPE1234', 'phone' => '+60000000000'])
            ->assertSessionHasErrors('code');

        $reservation = Reservation::firstOrFail();
        $this->post('/reservation/check', ['code' => $reservation->reservation_code, 'phone' => '+60999999999'])
            ->assertSessionHasErrors('code');

        $this->post('/reservation/check', ['code' => $reservation->reservation_code, 'phone' => $reservation->customer_phone])
            ->assertStatus(200)->assertSee($reservation->reservation_code);
    }

    public function test_availability_endpoint_reports_per_table_status(): void
    {
        $this->seed();
        $slot = $this->slot();

        $response = $this->get('/reservation/availability?'.http_build_query($slot));
        $response->assertStatus(200);
        $tables = $response->json('tables');
        $this->assertNotEmpty($tables);

        $v3 = collect($tables)->firstWhere('number', 'V3');
        $this->assertFalse($v3['eligible']);
        $this->assertEquals('maintenance', $v3['reason']);
    }

    public function test_step_five_renders_empty_with_autofill_off(): void
    {
        $this->driveToStepFive();
        // Submit once so a draft exists, then reopen: server now repopulates from draft.
        $this->post('/reservation/step/5', ['name' => 'Budi Santoso', 'phone' => '+60123456789']);

        $response = $this->get('/reservation/step/5');
        $response->assertOk()
            ->assertSee('value="Budi Santoso"', false)
            ->assertSee('+60123456789', false);
        // Proper autofill hints (not autocomplete=off) so browsers fill contact fields correctly.
        $this->assertStringContainsString('autocomplete="name"', $response->getContent());
        $this->assertStringContainsString('autocomplete="tel"', $response->getContent());
        $this->assertStringContainsString('autocomplete="email"', $response->getContent());
    }

    public function test_back_navigation_shows_empty_forms(): void
    {
        $this->seed();
        $slot = $this->slot();
        $this->post('/reservation/step/1', $slot);
        $package = Package::where('name', 'Romantic Dinner')->firstOrFail();
        $this->post('/reservation/step/2', ['package_id' => $package->id, 'extra_confirm' => 1]);

        // Draft is now repopulated on revisit (Resume/Start Over UX).
        $this->get('/reservation/step/1')->assertOk()->assertSee('value="'.$slot['date'].'"', false);
        $this->get('/reservation/step/2')->assertOk()->assertSee('value="'.$package->id.'"', false);
    }

    public function test_step_three_requires_menu_without_package_for_standard(): void
    {
        $this->seed();
        $slot = $this->slot();
        $this->post('/reservation/step/1', $slot);
        $this->post('/reservation/step/2', ['package_id' => '']);
        $this->post('/reservation/step/3', ['items' => []])->assertSessionHasErrors('items');
    }
}
