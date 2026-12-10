<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            AreaSeeder::class,
            CategorySeeder::class,
            MenuSeeder::class,
            PackageSeeder::class,
            TableSeeder::class,
            DemoReservationSeeder::class,
            ReviewSeeder::class,
        ]);
    }
}
