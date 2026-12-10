<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Insert-only: routine seeding never overwrites admin edits.
        $categories = [
            ['name' => 'Main Course', 'description' => 'Signature hearty dishes.', 'display_order' => 1],
            ['name' => 'Pasta', 'description' => 'Italian pasta selections.', 'display_order' => 2],
            ['name' => 'Appetizers', 'description' => 'Small plates to start.', 'display_order' => 0],
            ['name' => 'Salad', 'description' => 'Fresh salads.', 'display_order' => 3],
            ['name' => 'Dessert', 'description' => 'Sweet endings.', 'display_order' => 4],
            ['name' => 'Beverages', 'description' => 'Drinks and coffees.', 'display_order' => 5],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(['name' => $category['name']], $category + ['is_active' => true]);
        }
    }
}
