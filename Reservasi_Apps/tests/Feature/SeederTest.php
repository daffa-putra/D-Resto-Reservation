<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_are_idempotent_and_populate_demo_data(): void
    {
        $this->seed();
        $first = [
            Area::count(), Category::count(), Menu::count(),
            Package::count(), RestaurantTable::count(),
            Reservation::count(), Review::count(), User::count(),
        ];

        $this->seed();
        $second = [
            Area::count(), Category::count(), Menu::count(),
            Package::count(), RestaurantTable::count(),
            Reservation::count(), Review::count(), User::count(),
        ];

        $this->assertEquals($first, $second, 'Seeders must be idempotent');
        $this->assertGreaterThanOrEqual(3, Area::count());
        $this->assertGreaterThanOrEqual(5, Category::count());
        $this->assertGreaterThanOrEqual(13, Menu::count());
        $this->assertGreaterThanOrEqual(12, RestaurantTable::count());
        $this->assertGreaterThanOrEqual(3, Package::count());
        $this->assertGreaterThanOrEqual(1, User::where('email', config('dresto.admin_email'))->count());
    }
}
