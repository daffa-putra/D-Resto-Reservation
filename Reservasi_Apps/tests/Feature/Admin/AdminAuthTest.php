<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> */
    private function guardedUrls(): array
    {
        return [
            '/admin/dashboard',
            '/admin/reservations',
            '/admin/categories',
            '/admin/menus',
            '/admin/packages',
            '/admin/tables',
            '/admin/areas',
            '/admin/floor-plan',
            '/admin/reviews',
        ];
    }

    public function test_guests_are_redirected_from_all_admin_pages(): void
    {
        foreach ($this->guardedUrls() as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_customers_and_inactive_staff_cannot_access_admin(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();

        $inactive = User::factory()->create(['role' => 'admin', 'is_active' => false]);
        // Inactive users fail the admin gate even with a session.
        $this->actingAs($inactive)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_staff_role_can_access_admin_pages(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        foreach ($this->guardedUrls() as $url) {
            $this->actingAs($staff)->get($url)->assertOk();
        }
    }
}
