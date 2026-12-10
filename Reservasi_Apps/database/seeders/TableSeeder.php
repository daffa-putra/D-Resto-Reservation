<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\RestaurantTable;
use Illuminate\Database\Seeder;

class TableSeeder extends Seeder
{
    public function run(): void
    {
        $tables = [
            // Indoor T1-T6
            ['table_number' => 'T1', 'area' => 'Indoor', 'capacity' => 2, 'x' => 60, 'y' => 60],
            ['table_number' => 'T2', 'area' => 'Indoor', 'capacity' => 2, 'x' => 180, 'y' => 60],
            ['table_number' => 'T3', 'area' => 'Indoor', 'capacity' => 4, 'x' => 300, 'y' => 60],
            ['table_number' => 'T4', 'area' => 'Indoor', 'capacity' => 4, 'x' => 60, 'y' => 180],
            ['table_number' => 'T5', 'area' => 'Indoor', 'capacity' => 6, 'x' => 180, 'y' => 180],
            ['table_number' => 'T6', 'area' => 'Indoor', 'capacity' => 8, 'x' => 300, 'y' => 180],
            // Outdoor T7-T9
            ['table_number' => 'T7', 'area' => 'Outdoor', 'capacity' => 2, 'x' => 60, 'y' => 320],
            ['table_number' => 'T8', 'area' => 'Outdoor', 'capacity' => 4, 'x' => 180, 'y' => 320],
            ['table_number' => 'T9', 'area' => 'Outdoor', 'capacity' => 6, 'x' => 300, 'y' => 320],
            // VIP V1-V3
            ['table_number' => 'V1', 'area' => 'VIP', 'capacity' => 4, 'x' => 480, 'y' => 60],
            ['table_number' => 'V2', 'area' => 'VIP', 'capacity' => 6, 'x' => 480, 'y' => 180],
            ['table_number' => 'V3', 'area' => 'VIP', 'capacity' => 10, 'x' => 480, 'y' => 320, 'status' => 'maintenance'],
        ];

        foreach ($tables as $row) {
            $area = Area::where('name', $row['area'])->first();
            if (! $area) {
                continue;
            }

            RestaurantTable::updateOrCreate(
                ['table_number' => $row['table_number']],
                [
                    'area_id' => $area->id,
                    'capacity' => $row['capacity'],
                    'shape' => 'square',
                    'x_pos' => $row['x'],
                    'y_pos' => $row['y'],
                    'orientation' => null,
                    'operational_status' => $row['status'] ?? 'available',
                    'is_active' => true,
                ]
            );
        }
    }
}
