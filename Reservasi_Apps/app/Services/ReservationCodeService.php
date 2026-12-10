<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Str;

class ReservationCodeService
{
    /**
     * Generate a collision-safe 8-character uppercase code.
     * Uniqueness enforced by DB unique constraint; retry on collision.
     */
    public function generate(): string
    {
        do {
            $code = Str::upper(Str::random(8));
            // Restrict to unambiguous alphanumerics
            $code = strtr($code, ['0' => 'A', 'O' => 'B', '1' => 'C', 'I' => 'D']);
        } while (Reservation::where('reservation_code', $code)->exists());

        return $code;
    }
}
