<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    private function seedDemo(): void
    {
        $this->seed();
    }

    public function test_homepage_renders_all_sections_with_db_content(): void
    {
        $this->seedDemo();

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Exceptional Dining, Effortless Reservations');
        $response->assertSee('Nasi Goreng');
        $response->assertSee('Romantic Dinner');
        $response->assertSee('RM');
    }

    public function test_menu_page_lists_all_items_with_myr_prices(): void
    {
        $this->seedDemo();

        $response = $this->get('/menu');

        $response->assertStatus(200);
        foreach (['Nasi Goreng', 'Nasi Lemak', 'Ribeye Steak', 'Tiramisu', 'Iced Latte'] as $dish) {
            $response->assertSee($dish);
        }
        $response->assertSee('RM');
    }

    public function test_menu_category_filter_works(): void
    {
        $this->seedDemo();
        $dessert = Category::where('name', 'Dessert')->firstOrFail();

        $response = $this->get('/menu?category='.$dessert->id);

        $response->assertStatus(200);
        $response->assertSee('Tiramisu');
        $response->assertDontSee('Nasi Goreng');
    }

    public function test_menu_search_finds_matching_dish(): void
    {
        $this->seedDemo();

        $response = $this->get('/menu?q=salmon');

        $response->assertStatus(200);
        $response->assertSee('Grilled Salmon');
        $response->assertDontSee('Tiramisu');
    }

    public function test_menu_empty_search_shows_empty_state(): void
    {
        $this->seedDemo();

        $this->get('/menu?q=zzz-no-such-dish')->assertSee('No dishes found');
    }

    public function test_packages_page_shows_inclusions_addons_and_working_cta(): void
    {
        $this->seedDemo();

        $response = $this->get('/packages');

        $response->assertStatus(200);
        $response->assertSee('Romantic Dinner');
        $response->assertSee('Birthday Celebration');
        $response->assertSee('Family Gathering');
        $response->assertSee('Floral decoration');
        $response->assertSee('/reservation', false);
    }

    public function test_reviews_page_shows_only_approved(): void
    {
        $this->seedDemo();
        $table = RestaurantTable::firstOrFail();
        $day = now('Asia/Kuala_Lumpur')->subDays(6);
        $hidden = Reservation::create([
            'reservation_code' => 'TSTHID01',
            'customer_name' => 'Hidden Guest',
            'customer_phone' => '+60119999999',
            'guest_count' => 2,
            'reservation_date' => $day->toDateString(),
            'start_at' => $day->copy()->setTime(19, 0),
            'end_at' => $day->copy()->setTime(21, 0),
            'restaurant_table_id' => $table->id,
            'reservation_status' => 'completed',
            'payment_status' => 'paid',
            'subtotal' => 0,
            'total_amount' => 0,
        ]);
        Review::create(['reservation_id' => $hidden->id, 'rating' => 1, 'comment' => 'UNAPPROVED-XYZ', 'is_approved' => false]);

        $response = $this->get('/reviews');

        $response->assertStatus(200);
        $response->assertDontSee('UNAPPROVED-XYZ');
    }

    public function test_every_active_menu_photo_exists_locally(): void
    {
        $this->seedDemo();

        $missing = Menu::where('is_active', true)->get()->filter(
            fn ($menu) => ! $menu->photo_path || ! file_exists(storage_path('app/public/'.$menu->photo_path))
        );

        // Phase 4.5: Nasi Kerabu is the single documented placeholder
        // (no verified licensed photo found — see docs/IMAGE_ATTRIBUTION.md).
        $this->assertEquals(['Nasi Kerabu'], $missing->pluck('name')->all());
    }

    public function test_package_covers_and_hero_exist_locally(): void
    {
        $this->seedDemo();

        foreach (Package::where('is_active', true)->get() as $package) {
            $this->assertNotEmpty($package->cover_path, "Package {$package->name} has no cover");
            $this->assertFileExists(storage_path('app/public/'.$package->cover_path));
        }
        $this->assertFileExists(public_path('storage/restaurant/hero.jpg'));
    }
}
