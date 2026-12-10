<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;

class AreaSeeder extends Seeder
{
    public function run(): void
    {
        // Insert-only for rows; demo photos fill empty slots without
        // touching admin-uploaded replacements.
        $areas = [
            ['name' => 'Indoor', 'description' => 'Main air-conditioned dining hall.', 'display_order' => 1, 'photo' => 'areas/indoor.jpg'],
            ['name' => 'Outdoor', 'description' => 'Open-air garden seating.', 'display_order' => 2, 'photo' => 'areas/outdoor.jpg'],
            ['name' => 'VIP', 'description' => 'Private premium rooms.', 'display_order' => 3, 'photo' => 'areas/vip.jpg'],
        ];

        foreach ($areas as $area) {
            $row = Area::firstOrCreate(
                ['name' => $area['name']],
                ['description' => $area['description'], 'display_order' => $area['display_order'], 'photo_path' => $area['photo'], 'is_active' => true]
            );
            if (! $row->photo_path) {
                $row->update(['photo_path' => $area['photo']]);
            }
        }
    }
}
