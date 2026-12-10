<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_loads_with_black_gold_skeleton(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('D’RESTO');
        $response->assertSee('Exceptional Dining');
    }

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        // Framework default guest redirect is /login; /admin/login alias renders the same form.
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_non_admin_role_is_denied(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_admin_can_access_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($user)->get('/admin/dashboard')->assertStatus(200);
    }

    public function test_staff_can_access_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        $this->actingAs($user)->get('/admin/dashboard')->assertStatus(200);
    }
}
