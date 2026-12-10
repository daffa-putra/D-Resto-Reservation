<?php

namespace Tests\Feature\Admin;

use App\Models\Area;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableAreaFloorPlanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function futureBooking(string $tableNumber, string $phone): Reservation
    {
        $this->seed();
        $table = RestaurantTable::where('table_number', $tableNumber)->firstOrFail();

        return app(ReservationService::class)->create([
            'date' => now('Asia/Kuala_Lumpur')->addDays(9)->format('Y-m-d'), 'start_time' => '19:00', 'duration' => 120,
            'guests' => 2, 'package_id' => null, 'items' => [], 'table_id' => $table->id,
            'name' => 'Floor Guest', 'phone' => $phone,
            'email' => null, 'special_request' => null, 'payment_method' => 'pay_at_restaurant',
        ], 'adm-floor-'.uniqid());
    }

    private function tablePayload(RestaurantTable $table, array $overrides = []): array
    {
        return array_merge([
            'table_number' => $table->table_number, 'area_id' => $table->area_id, 'capacity' => $table->capacity,
            'shape' => $table->shape, 'x_pos' => $table->x_pos, 'y_pos' => $table->y_pos,
            'operational_status' => $table->operational_status, 'is_active' => true,
        ], $overrides);
    }

    public function test_tables_crud_and_duplicate_number_rejected(): void
    {
        $this->seed();
        $admin = $this->admin();
        $area = Area::firstOrFail();

        $this->actingAs($admin)->post('/admin/tables', [
            'table_number' => 'TX1', 'area_id' => $area->id, 'capacity' => 4, 'shape' => 'round',
            'x_pos' => 100, 'y_pos' => 100, 'operational_status' => 'available', 'is_active' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $table = RestaurantTable::where('table_number', 'TX1')->firstOrFail();
        $this->assertEquals('round', $table->shape);

        $this->actingAs($admin)->post('/admin/tables', [
            'table_number' => 'T1', 'area_id' => $area->id, 'capacity' => 2, 'shape' => 'square',
            'x_pos' => 10, 'y_pos' => 10, 'operational_status' => 'available',
        ])->assertSessionHasErrors('table_number');

        $this->actingAs($admin)->get("/admin/tables/{$table->id}")->assertOk()->assertSee('TX1');
    }

    public function test_unsafe_table_changes_blocked_with_message(): void
    {
        $this->futureBooking('T1', '+61'.random_int(10000000, 99999999));
        $admin = $this->admin();
        $t1 = RestaurantTable::where('table_number', 'T1')->firstOrFail();

        // Deactivate blocked.
        $this->actingAs($admin)->put("/admin/tables/{$t1->id}", $this->tablePayload($t1, ['is_active' => false]))
            ->assertSessionHasErrors('table');

        // Maintenance blocked.
        $this->actingAs($admin)->put("/admin/tables/{$t1->id}", $this->tablePayload($t1, ['operational_status' => 'maintenance']))
            ->assertSessionHasErrors('table');

        // Capacity cut below booked party blocked (T1 booking has 2 guests; cut to 1).
        $this->actingAs($admin)->put("/admin/tables/{$t1->id}", $this->tablePayload($t1, ['capacity' => 1]))
            ->assertSessionHasErrors('table');

        // Capacity increase allowed.
        $this->actingAs($admin)->put("/admin/tables/{$t1->id}", $this->tablePayload($t1, ['capacity' => 6]))
            ->assertSessionHasNoErrors();

        // Delete blocked by history.
        $this->actingAs($admin)->delete("/admin/tables/{$t1->id}")->assertSessionHasErrors('table');
    }

    public function test_areas_crud_with_safety_rules(): void
    {
        $this->seed();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/areas', [
            'name' => 'Test Zone', 'display_order' => 9, 'is_active' => true,
        ])->assertSessionHasNoErrors();
        $zone = Area::where('name', 'Test Zone')->firstOrFail();

        // Empty area deletes cleanly.
        $this->actingAs($admin)->delete("/admin/areas/{$zone->id}")->assertSessionHasNoErrors();

        // Seeded area with tables cannot be deleted or deactivated.
        $indoor = Area::where('name', 'Indoor')->firstOrFail();
        $this->actingAs($admin)->delete("/admin/areas/{$indoor->id}")->assertSessionHasErrors('area');
        $this->actingAs($admin)->put("/admin/areas/{$indoor->id}", [
            'name' => 'Indoor', 'display_order' => 1,
        ])->assertSessionHasErrors('area'); // is_active unchecked → false → blocked
    }

    public function test_floor_plan_save_persists_and_rejects_bad_coords(): void
    {
        $this->seed();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/floor-plan')->assertOk()->assertSee('Save Positions');

        $t1 = RestaurantTable::where('table_number', 'T1')->firstOrFail();
        $payload = ['tables' => [
            ['id' => $t1->id, 'x' => 555, 'y' => 444, 'shape' => 'round'],
        ]];

        $this->actingAs($admin)->postJson('/admin/floor-plan', $payload)
            ->assertOk()->assertJson(['ok' => true, 'updated' => 1]);

        $fresh = $t1->fresh();
        $this->assertEquals(555, $fresh->x_pos);
        $this->assertEquals(444, $fresh->y_pos);
        $this->assertEquals('round', $fresh->shape);

        // Out-of-bounds rejected.
        $this->actingAs($admin)->postJson('/admin/floor-plan', ['tables' => [
            ['id' => $t1->id, 'x' => 9999, 'y' => 10],
        ]])->assertStatus(422);
        $this->assertEquals(555, $t1->fresh()->x_pos);
    }

    public function test_guests_cannot_save_floor_plan(): void
    {
        $this->seed();
        $t1 = RestaurantTable::where('table_number', 'T1')->firstOrFail();

        $this->postJson('/admin/floor-plan', ['tables' => [
            ['id' => $t1->id, 'x' => 10, 'y' => 10],
        ]])->assertUnauthorized();
        $this->assertNotEquals(10, $t1->fresh()->x_pos);
    }

    public function test_public_plan_reflects_saved_positions(): void
    {
        $this->seed();
        $t1 = RestaurantTable::where('table_number', 'T1')->firstOrFail();
        $t1->update(['x_pos' => 777, 'y_pos' => 666]);

        // Drive the public wizard to the table step.
        $slot = ['date' => now('Asia/Kuala_Lumpur')->addDays(9)->format('Y-m-d'), 'start_time' => '19:00', 'duration' => 120, 'guests' => 2];
        $this->post('/reservation/step/1', $slot);
        $this->post('/reservation/step/2', ['package_id' => '']);
        $menu = \App\Models\Menu::firstOrFail();
        $this->post('/reservation/step/3', ['items' => [$menu->id => 1]]);

        $this->get('/reservation/step/4')->assertOk()->assertSee('777', false);
    }
}
