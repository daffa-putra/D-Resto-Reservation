<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\PackageAddon;
use Illuminate\Database\Seeder;

/**
 * Realistic mid-range fine-dining catalog (MYR).
 *
 * Safe to re-run: packages are matched by UNIQUE name via updateOrCreate,
 * add-ons by (package_id, name). No package with existing bookings is
 * deleted; legacy add-ons not in the catalog are deactivated (kept for
 * history). Booking snapshots (package_snapshot / reservation items) are
 * never touched here, so old bookings keep their frozen prices.
 *
 * Pricing note: the booking engine treats `max_guests` as the included
 * headcount (GroupBookingService::analyze + ReservationService snapshot
 * `included_guests = max_guests`; surcharge only above max_guests via
 * `extra_guest_price` + `per_guest` policy). There is no separate
 * `included_guests` column, so the "already included" headcount from the
 * brief is communicated in description/inclusions text, while the
 * chargeable baseline stays `max_guests` (no logic change, no migration).
 */
class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Romantic Dinner',
                'description' => "3-course set menu for two, welcome mocktails, rose table setting. Base price covers 2 guests.",
                'price' => 259.00, 'policy' => 'included', 'extra' => null,
                'cover' => 'packages/romantic-dinner.jpg',
                'min_guests' => 2, 'max_guests' => 2,
                'inclusions' => '3-course set menu for 2, 2x welcome mocktails, rose table setting',
                'addons' => [
                    ['name' => 'Floral decoration', 'description' => 'Rose table arrangement.', 'price' => 150.00],
                    ['name' => 'Photographer (1 hour)', 'description' => 'One hour table-side photo session.', 'price' => 250.00],
                ],
            ],
            [
                'name' => 'Anniversary Dinner',
                'description' => "4-course set menu, special anniversary dessert, greeting card. Base price covers 2 guests.",
                'price' => 299.00, 'policy' => 'included', 'extra' => null,
                'cover' => 'packages/anniversary-dinner.jpg',
                'min_guests' => 2, 'max_guests' => 2,
                'inclusions' => '4-course set menu for 2, anniversary dessert, greeting card',
                'addons' => [
                    ['name' => 'Floral decoration', 'description' => 'Anniversary table flowers.', 'price' => 150.00],
                    ['name' => 'Extra celebration cake (1 kg)', 'description' => 'Additional 1 kg celebration cake.', 'price' => 120.00],
                ],
            ],
            [
                'name' => 'Private VIP Dining',
                'description' => "Private room, 5-course chef's tasting menu, dedicated server. Base price covers 4 guests; each guest above 8 is charged RM 199.",
                'price' => 899.00, 'policy' => 'per_guest', 'extra' => 199.00,
                'cover' => 'packages/private-vip-dining.jpg',
                'min_guests' => 2, 'max_guests' => 8,
                'inclusions' => 'Private room, 5-course tasting menu, dedicated server (base covers 4 guests)',
                'addons' => [
                    ['name' => 'Free-flow mocktails per guest', 'description' => 'Free-flow mocktails for the table.', 'price' => 25.00],
                    ['name' => 'Photographer (1 hour)', 'description' => 'One hour private photo session.', 'price' => 250.00],
                ],
            ],
            [
                'name' => 'Birthday Celebration',
                'description' => "Set menu, 1 kg celebration cake, balloon decoration. Base price covers 4 guests; each guest above 20 is charged RM 89.",
                'price' => 459.00, 'policy' => 'per_guest', 'extra' => 89.00,
                'cover' => 'packages/birthday-celebration.jpg',
                'min_guests' => 4, 'max_guests' => 20,
                'inclusions' => 'Set menu, 1 kg celebration cake, balloon decoration (base covers 4 guests)',
                'addons' => [
                    ['name' => 'Extra celebration cake (1 kg)', 'description' => 'Additional 1 kg cake.', 'price' => 120.00],
                    ['name' => 'Free-flow mocktails per guest', 'description' => 'Free-flow mocktails per guest.', 'price' => 25.00],
                ],
            ],
            [
                'name' => 'Graduation Celebration',
                'description' => "Set menu, congratulation banner, table photo. Base price covers 5 guests; each guest above 15 is charged RM 85.",
                'price' => 499.00, 'policy' => 'per_guest', 'extra' => 85.00,
                'cover' => 'packages/graduation-celebration.jpg',
                'min_guests' => 4, 'max_guests' => 15,
                'inclusions' => 'Set menu, congratulation banner, table photo (base covers 5 guests)',
                'addons' => [
                    ['name' => 'Photographer (1 hour)', 'description' => 'One hour graduation photo session.', 'price' => 250.00],
                    ['name' => 'Free-flow mocktails per guest', 'description' => 'Free-flow mocktails per guest.', 'price' => 25.00],
                ],
            ],
            [
                'name' => 'Engagement Celebration',
                'description' => "Premium set menu, floral decoration, dedicated area. Base price covers 10 guests; each guest above 40 is charged RM 115.",
                'price' => 1299.00, 'policy' => 'per_guest', 'extra' => 115.00,
                'cover' => 'packages/engagement-celebration.jpg',
                'min_guests' => 10, 'max_guests' => 40,
                'inclusions' => 'Premium set menu, floral decoration, dedicated area (base covers 10 guests)',
                'addons' => [
                    ['name' => 'Floral decoration', 'description' => 'Full engagement floral setup.', 'price' => 150.00],
                    ['name' => 'Photographer (1 hour)', 'description' => 'One hour engagement photo session.', 'price' => 250.00],
                ],
            ],
            [
                'name' => 'Family Gathering',
                'description' => "Family-style sharing menu, free-flow soft drinks. Base price covers 8 guests; each guest above 30 is charged RM 79.",
                'price' => 699.00, 'policy' => 'per_guest', 'extra' => 79.00,
                'cover' => 'packages/family-gathering.jpg',
                'min_guests' => 6, 'max_guests' => 30,
                'inclusions' => 'Family-style sharing menu, free-flow soft drinks (base covers 8 guests)',
                'addons' => [
                    ['name' => 'Extra celebration cake (1 kg)', 'description' => 'Additional 1 kg cake.', 'price' => 120.00],
                    ['name' => 'Free-flow mocktails per guest', 'description' => 'Free-flow mocktails per guest.', 'price' => 25.00],
                ],
            ],
            [
                'name' => 'Reunion Dinner',
                'description' => "Sharing menu, semi-private area. Base price covers 6 guests; each guest above 25 is charged RM 85.",
                'price' => 549.00, 'policy' => 'per_guest', 'extra' => 85.00,
                'cover' => 'packages/reunion-dinner.jpg',
                'min_guests' => 6, 'max_guests' => 25,
                'inclusions' => 'Sharing menu, semi-private area (base covers 6 guests)',
                'addons' => [
                    ['name' => 'Free-flow mocktails per guest', 'description' => 'Free-flow mocktails per guest.', 'price' => 25.00],
                    ['name' => 'Projector & microphone set', 'description' => 'Projector and microphone for speeches.', 'price' => 100.00],
                ],
            ],
            [
                'name' => 'Baby Shower',
                'description' => "High tea set, themed decoration, cake. Base price covers 10 guests; each guest above 25 is charged RM 75.",
                'price' => 799.00, 'policy' => 'per_guest', 'extra' => 75.00,
                'cover' => 'packages/baby-shower.jpg',
                'min_guests' => 8, 'max_guests' => 25,
                'inclusions' => 'High tea set, themed decoration, cake (base covers 10 guests)',
                'addons' => [
                    ['name' => 'Floral decoration', 'description' => 'Themed floral decoration.', 'price' => 150.00],
                    ['name' => 'Extra celebration cake (1 kg)', 'description' => 'Additional 1 kg cake.', 'price' => 120.00],
                ],
            ],
            [
                'name' => 'Business Meeting Lunch',
                'description' => "Lunch set, coffee/tea, quiet area with projector. Base price covers 6 guests; each guest above 12 is charged RM 69.",
                'price' => 459.00, 'policy' => 'per_guest', 'extra' => 69.00,
                'cover' => 'packages/business-lunch.jpg',
                'min_guests' => 4, 'max_guests' => 12,
                'inclusions' => 'Lunch set, coffee/tea, quiet area with projector (base covers 6 guests)',
                'addons' => [
                    ['name' => 'Projector & microphone set', 'description' => 'Dedicated projector and microphone.', 'price' => 100.00],
                    ['name' => 'Free-flow mocktails per guest', 'description' => 'Free-flow mocktails per guest.', 'price' => 25.00],
                ],
            ],
            [
                'name' => 'Corporate Dinner',
                'description' => "Set menu, enclosed area, microphone & projector. Base price covers 25 guests; each guest above 60 is charged RM 109.",
                'price' => 2999.00, 'policy' => 'per_guest', 'extra' => 109.00,
                'cover' => 'packages/corporate-dinner.jpg',
                'min_guests' => 20, 'max_guests' => 60,
                'inclusions' => 'Set menu, enclosed area, microphone & projector (base covers 25 guests)',
                'addons' => [
                    ['name' => 'Projector & microphone set', 'description' => 'Event projector and microphone.', 'price' => 100.00],
                    ['name' => 'Free-flow mocktails per guest', 'description' => 'Free-flow mocktails per guest.', 'price' => 25.00],
                ],
            ],
            [
                'name' => 'Wedding Reception',
                'description' => "Buffet or set menu, stage decoration, MC area. Base price covers 80 guests; each guest above 100 is charged RM 105.",
                'price' => 8999.00, 'policy' => 'per_guest', 'extra' => 105.00,
                'cover' => 'packages/wedding-reception.jpg',
                'min_guests' => 50, 'max_guests' => 100,
                'inclusions' => 'Buffet or set menu, stage decoration, MC area (base covers 80 guests)',
                'addons' => [
                    ['name' => 'Floral decoration', 'description' => 'Full stage floral decoration.', 'price' => 150.00],
                    ['name' => 'Photographer (1 hour)', 'description' => 'One hour wedding photo session.', 'price' => 250.00],
                ],
            ],
        ];

        foreach ($packages as $pkg) {
            $package = Package::updateOrCreate(
                ['name' => $pkg['name']],
                [
                    'description' => $pkg['description'],
                    'price' => $pkg['price'],
                    'pricing_policy' => $pkg['policy'],
                    'extra_guest_price' => $pkg['extra'],
                    'setup_fee' => null,
                    'cover_path' => $pkg['cover'],
                    'min_guests' => $pkg['min_guests'],
                    'max_guests' => $pkg['max_guests'],
                    'inclusions' => $pkg['inclusions'],
                    'is_active' => true,
                ]
            );

            $wanted = [];
            foreach ($pkg['addons'] as $addon) {
                $wanted[] = $addon['name'];
                PackageAddon::updateOrCreate(
                    ['package_id' => $package->id, 'name' => $addon['name']],
                    $addon + ['is_active' => true]
                );
            }

            // Deactivate legacy add-ons no longer in the catalog (kept for
            // history; snapshots already frozen on reservations).
            if (! empty($wanted)) {
                PackageAddon::where('package_id', $package->id)
                    ->whereNotIn('name', $wanted)
                    ->update(['is_active' => false]);
            }
        }
    }
}
