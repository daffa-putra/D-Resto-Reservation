<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Database\Seeder;

/**
 * Phase 4.5: 40 demo dishes. Insert-only (firstOrCreate) — routine
 * seeding never overwrites admin-customised prices, photos or flags.
 * Nasi Kerabu has no verified licensed photo: photo_path stays null and
 * the UI renders a labelled placeholder (see docs/IMAGE_ATTRIBUTION.md).
 */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            'Main Course' => [
                ['name' => 'Nasi Goreng', 'description' => 'Malay-style fried rice with prawn and fried egg.', 'price' => 22, 'photo' => 'menus/nasi-goreng.jpg'],
                ['name' => 'Nasi Lemak', 'description' => 'Coconut rice with sambal, anchovies, egg.', 'price' => 18, 'photo' => 'menus/nasi-lemak.jpg'],
                ['name' => 'Nasi Kerabu', 'description' => 'Blue butterfly-pea rice with herbs and grilled chicken.', 'price' => 20, 'photo' => null],
                ['name' => 'Ayam Percik', 'description' => 'Grilled chicken in spiced percik coconut gravy.', 'price' => 30, 'photo' => 'menus/ayam-percik.jpg'],
                ['name' => 'Chicken Teriyaki', 'description' => 'Grilled chicken glazed in teriyaki sauce.', 'price' => 28, 'photo' => 'menus/chicken-teriyaki.jpg'],
                ['name' => 'Grilled Salmon', 'description' => 'Grilled salmon fillet with herbs.', 'price' => 48, 'photo' => 'menus/grilled-salmon.jpg'],
                ['name' => 'Ribeye Steak', 'description' => 'Premium ribeye, medium cooked.', 'price' => 68, 'photo' => 'menus/ribeye-steak.jpg'],
                ['name' => 'Lamb Chop', 'description' => 'Grilled lamb chops with rosemary jus.', 'price' => 58, 'photo' => 'menus/lamb-chop.jpg'],
                ['name' => 'Fish and Chips', 'description' => 'Crispy battered fish with fries and tartar.', 'price' => 32, 'photo' => 'menus/fish-and-chips.jpg'],
                ['name' => 'Butter Chicken Rice', 'description' => 'Creamy butter chicken served with rice.', 'price' => 26, 'photo' => 'menus/butter-chicken-rice.jpg'],
            ],
            'Pasta' => [
                ['name' => 'Spaghetti Carbonara', 'description' => 'Creamy carbonara with beef bacon.', 'price' => 32, 'photo' => 'menus/spaghetti-carbonara.jpg'],
                ['name' => 'Spaghetti Bolognese', 'description' => 'Classic beef bolognese.', 'price' => 30, 'photo' => 'menus/spaghetti-bolognese.jpg'],
                ['name' => 'Truffle Pasta', 'description' => 'Truffle cream pasta.', 'price' => 36, 'photo' => 'menus/truffle-pasta.jpg'],
                ['name' => 'Aglio Olio', 'description' => 'Garlic, olive oil and chilli flakes spaghetti.', 'price' => 28, 'photo' => 'menus/aglio-olio.jpg'],
                ['name' => 'Seafood Marinara', 'description' => 'Prawn and squid tomato marinara pasta.', 'price' => 42, 'photo' => 'menus/seafood-marinara.jpg'],
                ['name' => 'Creamy Mushroom Pasta', 'description' => 'Mushroom cream sauce pasta.', 'price' => 34, 'photo' => 'menus/creamy-mushroom-pasta.jpg'],
            ],
            'Appetizers' => [
                ['name' => 'Mushroom Soup', 'description' => 'Creamy mushroom soup with croutons.', 'price' => 16, 'photo' => 'menus/mushroom-soup.jpg'],
                ['name' => 'Garlic Bread', 'description' => 'Toasted garlic butter bread.', 'price' => 12, 'photo' => 'menus/garlic-bread.jpg'],
                ['name' => 'Chicken Wings', 'description' => 'Fried chicken wings with herbs.', 'price' => 22, 'photo' => 'menus/chicken-wings.jpg'],
                ['name' => 'Calamari Rings', 'description' => 'Crispy calamari with dipping sauce.', 'price' => 26, 'photo' => 'menus/calamari-rings.jpg'],
                ['name' => 'Bruschetta', 'description' => 'Italian bruschetta with fresh tomatoes.', 'price' => 18, 'photo' => 'menus/bruschetta.jpg'],
                ['name' => 'Spring Rolls', 'description' => 'Fried spring rolls with sweet chilli.', 'price' => 14, 'photo' => 'menus/spring-rolls.jpg'],
            ],
            'Salad' => [
                ['name' => 'Caesar Salad', 'description' => 'Romaine, parmesan, caesar dressing.', 'price' => 24, 'photo' => 'menus/caesar-salad.jpg'],
                ['name' => 'Greek Salad', 'description' => 'Mediterranean salad with feta and olives.', 'price' => 26, 'photo' => 'menus/greek-salad.jpg'],
                ['name' => 'Garden Salad', 'description' => 'Fresh garden salad with croutons.', 'price' => 22, 'photo' => 'menus/garden-salad.jpg'],
            ],
            'Dessert' => [
                ['name' => 'Chocolate Lava Cake', 'description' => 'Warm chocolate cake with molten core.', 'price' => 18, 'photo' => 'menus/chocolate-lava-cake.jpg'],
                ['name' => 'Tiramisu', 'description' => 'Classic Italian tiramisu.', 'price' => 20, 'photo' => 'menus/tiramisu.jpg'],
                ['name' => 'Cheesecake', 'description' => 'Cherry cheesecake slice.', 'price' => 22, 'photo' => 'menus/cheesecake.jpg'],
                ['name' => 'Crème Brûlée', 'description' => 'Vanilla custard with caramelised sugar.', 'price' => 24, 'photo' => 'menus/creme-brulee.jpg'],
                ['name' => 'Brownies with Ice Cream', 'description' => 'Fudge brownie with vanilla ice cream.', 'price' => 20, 'photo' => 'menus/brownies-ice-cream.jpg'],
                ['name' => 'Fruit Platter', 'description' => 'Sliced seasonal fruits on tray.', 'price' => 25, 'photo' => 'menus/fruit-platter.jpg'],
            ],
            'Beverages' => [
                ['name' => 'Fresh Orange Juice', 'description' => 'Freshly squeezed orange juice.', 'price' => 12, 'photo' => 'menus/fresh-orange-juice.jpg'],
                ['name' => 'Iced Latte', 'description' => 'Chilled espresso with milk.', 'price' => 14, 'photo' => 'menus/iced-latte.jpg'],
                ['name' => 'Cappuccino', 'description' => 'Classic cappuccino with foam.', 'price' => 13, 'photo' => 'menus/cappuccino.jpg'],
                ['name' => 'Matcha Latte', 'description' => 'Ceremonial matcha with milk.', 'price' => 15, 'photo' => 'menus/matcha-latte.jpg'],
                ['name' => 'Lemon Tea', 'description' => 'Iced tea with lemon slices.', 'price' => 10, 'photo' => 'menus/lemon-tea.jpg'],
                ['name' => 'Fresh Watermelon Juice', 'description' => 'Freshly pressed watermelon juice.', 'price' => 13, 'photo' => 'menus/watermelon-juice.jpg'],
                ['name' => 'Mango Smoothie', 'description' => 'Thick mango smoothie.', 'price' => 15, 'photo' => 'menus/mango-smoothie.jpg'],
                ['name' => 'Hot Chocolate', 'description' => 'Smooth hot chocolate in cup.', 'price' => 14, 'photo' => 'menus/hot-chocolate.jpg'],
                ['name' => 'Mineral Water', 'description' => 'Chilled mineral water.', 'price' => 5, 'photo' => 'menus/mineral-water.jpg'],
            ],
        ];

        foreach ($items as $categoryName => $menus) {
            $category = Category::where('name', $categoryName)->first();
            if (! $category) {
                continue;
            }

            foreach ($menus as $menu) {
                Menu::firstOrCreate(
                    ['name' => $menu['name']],
                    [
                        'category_id' => $category->id,
                        'description' => $menu['description'],
                        'price' => $menu['price'],
                        'photo_path' => $menu['photo'],
                        'is_available' => true,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
