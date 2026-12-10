<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_expanded_catalog_counts_and_no_duplicate_names(): void
    {
        $this->seed();

        $this->assertGreaterThanOrEqual(40, Menu::count());
        $this->assertGreaterThanOrEqual(12, Package::count());
        $this->assertGreaterThanOrEqual(6, Category::count());

        $this->assertSame(Menu::count(), Menu::distinct()->count('name'));
        $this->assertSame(Package::count(), Package::distinct()->count('name'));

        foreach (['Nasi Kerabu', 'Ayam Percik', 'Lamb Chop', 'Aglio Olio', 'Cheesecake', 'Matcha Latte'] as $dish) {
            $this->assertNotNull(Menu::where('name', $dish)->first(), "Missing dish: {$dish}");
        }
        foreach (['Wedding Reception', 'Corporate Dinner', 'Private VIP Dining', 'Baby Shower'] as $pack) {
            $this->assertNotNull(Package::where('name', $pack)->first(), "Missing package: {$pack}");
        }
        $this->assertNotNull(Category::where('name', 'Appetizers')->first());
    }

    public function test_every_record_has_photo_or_documented_placeholder(): void
    {
        $this->seed();

        $missingMenus = Menu::whereNotNull('photo_path')->get()
            ->filter(fn ($m) => ! file_exists(storage_path('app/public/'.$m->photo_path)));
        $this->assertCount(0, $missingMenus, 'Missing files: '.$missingMenus->pluck('name')->join(', '));

        // Exactly one documented placeholder is allowed.
        $this->assertEquals(['Nasi Kerabu'], Menu::whereNull('photo_path')->pluck('name')->all());

        $missingPackages = Package::whereNotNull('cover_path')->get()
            ->filter(fn ($p) => ! file_exists(storage_path('app/public/'.$p->cover_path)));
        $this->assertCount(0, $missingPackages, 'Missing covers: '.$missingPackages->pluck('name')->join(', '));
        $this->assertEquals(0, Package::whereNull('cover_path')->count());
    }

    public function test_valid_prices_and_seeding_preserves_admin_edits(): void
    {
        $this->seed();

        $this->assertEquals(0, Menu::where('price', '<', 0)->count());
        $this->assertEquals(0, Package::where('price', '<', 0)->count());

        $nasi = Menu::where('name', 'Nasi Goreng')->firstOrFail();
        $nasi->update(['price' => 123.45, 'photo_path' => 'menus/custom.jpg']);

        $this->seed(); // routine re-seed must not overwrite admin values

        $this->assertEquals(123.45, (float) $nasi->fresh()->price);
        $this->assertEquals('menus/custom.jpg', $nasi->fresh()->photo_path);
        $this->assertEquals(40, Menu::count());
    }
}
