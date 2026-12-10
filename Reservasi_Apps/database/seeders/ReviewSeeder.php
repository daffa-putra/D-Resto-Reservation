<?php

namespace Database\Seeders;

use App\Models\Reservation;
use App\Models\Review;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $reservation = Reservation::where('reservation_status', Reservation::STATUS_COMPLETED)->first();

        if (! $reservation) {
            return;
        }

        Review::updateOrCreate(
            ['reservation_id' => $reservation->id],
            [
                'rating' => 5,
                'comment' => 'Excellent food and service. Demo review.',
                'is_approved' => true,
            ]
        );
    }
}
