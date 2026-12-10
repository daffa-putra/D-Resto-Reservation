<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    public function test_categories_crud_and_safe_delete(): void
    {
        $this->seed();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Test Cat', 'description' => 'desc', 'display_order' => 9, 'is_active' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $cat = Category::where('name', 'Test Cat')->firstOrFail();

        $this->actingAs($admin)->put("/admin/categories/{$cat->id}", [
            'name' => 'Test Cat', 'description' => 'new', 'display_order' => 3,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(3, $cat->fresh()->display_order);
        $this->assertFalse((bool) $cat->fresh()->is_active); // unchecked checkbox

        // Duplicate name rejected.
        $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Dessert', 'display_order' => 1,
        ])->assertSessionHasErrors('name');

        // Seeded category with menus cannot be deleted.
        $dessert = Category::where('name', 'Dessert')->firstOrFail();
        $this->actingAs($admin)->delete("/admin/categories/{$dessert->id}")
            ->assertSessionHasErrors('category');
        $this->assertNotNull($dessert->fresh());

        // Empty category deletes cleanly.
        $this->actingAs($admin)->delete("/admin/categories/{$cat->id}")->assertSessionHasNoErrors();
        $this->assertNull(Category::find($cat->id));
    }

    public function test_menus_crud_search_filter_and_snapshots(): void
    {
        $this->seed();
        $admin = $this->admin();
        Storage::fake('public');

        $dessert = Category::where('name', 'Dessert')->firstOrFail();
        $this->actingAs($admin)->post('/admin/menus', [
            'name' => 'Test Cake', 'category_id' => $dessert->id,
            'description' => 'yum', 'price' => '9.50',
            'photo' => UploadedFile::fake()->image('cake.jpg', 800, 600),
            'is_available' => true, 'is_active' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $menu = Menu::where('name', 'Test Cake')->firstOrFail();
        Storage::disk('public')->assertExists($menu->photo_path);

        // Search + filter find it.
        $this->actingAs($admin)->get('/admin/menus?q=Test+Cake')->assertSee('Test Cake');
        $this->actingAs($admin)->get('/admin/menus?category='.$dessert->id)->assertSee('Test Cake');

        // Invalid upload rejected.
        $this->actingAs($admin)->post('/admin/menus', [
            'name' => 'Bad Dish', 'category_id' => $dessert->id, 'price' => '5',
            'photo' => UploadedFile::fake()->create('evil.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('photo');

        // Price change does not rewrite booking snapshots.
        $nasi = Menu::where('name', 'Nasi Goreng')->firstOrFail();
        $oldTotal = Reservation::whereHas('items', fn ($q) => $q->where('menu_id', $nasi->id))->first()?->total_amount;
        $this->actingAs($admin)->put("/admin/menus/{$nasi->id}", [
            'name' => 'Nasi Goreng', 'category_id' => $nasi->category_id, 'price' => '99.99',
        ])->assertSessionHasNoErrors();
        if ($oldTotal !== null) {
            $this->assertEquals((float) $oldTotal, (float) Reservation::whereHas('items', fn ($q) => $q->where('menu_id', $nasi->id))->first()->total_amount);
        }

        // Menu in booking history cannot be deleted.
        $this->actingAs($admin)->delete("/admin/menus/{$nasi->id}")->assertSessionHasErrors('menu');

        // Fresh menu with uploaded photo deletes cleanly.
        $this->actingAs($admin)->delete("/admin/menus/{$menu->id}")->assertSessionHasNoErrors();
        $this->assertNull(Menu::find($menu->id));
    }

    public function test_packages_and_addons_crud_with_snapshot_safety(): void
    {
        $this->seed();
        $admin = $this->admin();
        Storage::fake('public');

        $this->actingAs($admin)->post('/admin/packages', [
            'name' => 'Test Pack', 'description' => 'd', 'price' => '100',
            'min_guests' => 2, 'max_guests' => 4, 'is_active' => true,
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
        ])->assertSessionHasNoErrors();
        $package = Package::where('name', 'Test Pack')->firstOrFail();
        Storage::disk('public')->assertExists($package->cover_path);

        // Add-on CRUD.
        $this->actingAs($admin)->post("/admin/packages/{$package->id}/addons", [
            'name' => 'Extra', 'price' => '10', 'is_active' => true,
        ])->assertSessionHasNoErrors();
        $addon = $package->addons()->firstOrFail();
        $this->actingAs($admin)->patch("/admin/packages/{$package->id}/addons/{$addon->id}", [
            'name' => 'Extra', 'price' => '15',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(15.0, (float) $addon->fresh()->price);
        $this->actingAs($admin)->delete("/admin/packages/{$package->id}/addons/{$addon->id}")->assertSessionHasNoErrors();
        $this->assertEquals(0, $package->addons()->count());

        // Package referenced by a booking cannot be deleted (seed has none; create one).
        $romantic = Package::where('name', 'Romantic Dinner')->firstOrFail();
        $table = RestaurantTable::where('table_number', 'T2')->firstOrFail();
        app(ReservationService::class)->create([
            'date' => now('Asia/Kuala_Lumpur')->addDays(9)->format('Y-m-d'), 'start_time' => '19:00', 'duration' => 120,
            'guests' => 2, 'package_id' => $romantic->id, 'items' => [], 'table_id' => $table->id,
            'name' => 'Pack Guest', 'phone' => '+61'.random_int(10000000, 99999999),
            'email' => null, 'special_request' => null, 'payment_method' => 'pay_at_restaurant',
        ], 'adm-pack-'.uniqid());

        $this->actingAs($admin)->delete("/admin/packages/{$romantic->id}")->assertSessionHasErrors('package');

        // Unreferenced package deletes.
        $this->actingAs($admin)->delete("/admin/packages/{$package->id}")->assertSessionHasNoErrors();
        $this->assertNull(Package::find($package->id));
    }
}
