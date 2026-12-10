<?php

namespace Tests\Unit;

use App\Services\ReservationCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReservationCodeTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function generates_eight_character_uppercase_codes(): void
    {
        $svc = new ReservationCodeService;
        $codes = collect(range(1, 20))->map(fn () => $svc->generate());

        foreach ($codes as $code) {
            $this->assertEquals(8, strlen($code));
            $this->assertEquals(strtoupper($code), $code);
        }
        $this->assertEquals(20, $codes->unique()->count(), 'Codes must be unique');
    }
}
