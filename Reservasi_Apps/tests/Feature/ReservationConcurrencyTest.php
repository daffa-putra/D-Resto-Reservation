<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\AvailabilityService;
use App\Services\ReservationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Double-booking protection: overlap matrix + a real PostgreSQL
 * concurrency test (two processes, same table + time slot).
 *
 * NOTE: this class intentionally avoids RefreshDatabase — the forked
 * processes need committed rows and their own connections.
 */
class ReservationConcurrencyTest extends TestCase
{
    private function payload(RestaurantTable $table, string $phone, string $date, string $start = '19:00'): array
    {
        return [
            'date' => $date,
            'start_time' => $start,
            'duration' => 120,
            'guests' => 2,
            'package_id' => null,
            'items' => [],
            'table_id' => $table->id,
            'name' => 'Concurrency Guest',
            'phone' => $phone,
            'email' => null,
            'special_request' => null,
            'payment_method' => 'pay_at_restaurant',
        ];
    }

    public function test_overlap_matrix_and_cancelled_releases_table(): void
    {
        $uniq = Str::random(6);
        $area = Area::create(['name' => 'Conc Area '.$uniq, 'display_order' => 99]);
        $t1 = RestaurantTable::create([
            'table_number' => 'CC1'.$uniq, 'area_id' => $area->id, 'capacity' => 4,
            'x_pos' => 0, 'y_pos' => 0, 'operational_status' => 'available',
        ]);
        $t2 = RestaurantTable::create([
            'table_number' => 'CC2'.$uniq, 'area_id' => $area->id, 'capacity' => 4,
            'x_pos' => 100, 'y_pos' => 0, 'operational_status' => 'available',
        ]);
        $date = now('Asia/Kuala_Lumpur')->addDays(3)->format('Y-m-d');
        $svc = app(ReservationService::class);

        try {
            $first = $svc->create($this->payload($t1, '+61'.random_int(10000000, 99999999), $date), 'idem-'.$uniq.'-1');

            // Overlap 20:00–22:00 on same table → rejected.
            $rejected = false;
            try {
                $svc->create($this->payload($t1, '+61'.random_int(10000000, 99999999), $date, '20:00'), 'idem-'.$uniq.'-2');
            } catch (ValidationException) {
                $rejected = true;
            }
            $this->assertTrue($rejected, 'Overlapping booking must be rejected');

            // Adjacent 21:00–23:00 on same table → allowed.
            $adjacent = $svc->create($this->payload($t1, '+61'.random_int(10000000, 99999999), $date, '21:00'), 'idem-'.$uniq.'-3');
            $this->assertNotNull($adjacent->id);

            // Same time, different table → allowed.
            $other = $svc->create($this->payload($t2, '+61'.random_int(10000000, 99999999), $date), 'idem-'.$uniq.'-4');
            $this->assertNotNull($other->id);

            // Cancelled reservation releases the table.
            $first->update(['reservation_status' => Reservation::STATUS_CANCELLED]);
            $avail = app(AvailabilityService::class);
            $slot = $svc->buildSlot($date, '19:00', 120);
            $check = $avail->checkTable($t1->id, $slot['start'], $slot['end'], 2);
            // Still blocked by the adjacent 21:00 booking? No — 19:00–21:00 vs 21:00–23:00 is adjacent, not overlapping.
            $this->assertTrue($check['eligible'], 'Cancelled booking must not block, adjacent slots allowed');
        } finally {
            Reservation::whereIn('idempotency_key', ['idem-'.$uniq.'-1', 'idem-'.$uniq.'-3', 'idem-'.$uniq.'-4'])->delete();
            $t1->delete();
            $t2->delete();
            $area->delete();
        }
    }

    public function test_simultaneous_overlapping_submissions_only_one_succeeds(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('pcntl not available.');
        }

        $uniq = Str::random(6);
        $area = Area::create(['name' => 'Race Area '.$uniq, 'display_order' => 99]);
        $table = RestaurantTable::create([
            'table_number' => 'RC'.$uniq, 'area_id' => $area->id, 'capacity' => 4,
            'x_pos' => 0, 'y_pos' => 0, 'operational_status' => 'available',
        ]);
        $date = now('Asia/Kuala_Lumpur')->addDays(4)->format('Y-m-d');

        // Drop all connections so parent + child each reconnect independently.
        DB::disconnect();

        $pid = pcntl_fork();
        if ($pid === -1) {
            $this->fail('Could not fork test processes.');
        }

        $attempt = function (string $suffix) use ($table, $date, $uniq) {
            try {
                app(ReservationService::class)->create(
                    $this->payload($table, '+62'.random_int(10000000, 99999999), $date),
                    'race-'.$uniq.'-'.$suffix
                );

                return 10; // booked
            } catch (ValidationException) {
                return 20; // gracefully rejected
            } catch (\Throwable) {
                return 30; // unexpected
            }
        };

        if ($pid === 0) {
            exit($attempt('b'));
        }

        $parentCode = $attempt('a');
        pcntl_waitpid($pid, $status);
        $childCode = pcntl_wexitstatus($status);

        try {
            $this->assertContains($parentCode, [10, 20], 'Parent must finish cleanly');
            $this->assertContains($childCode, [10, 20], 'Child must finish cleanly');
            $this->assertTrue(
                ($parentCode === 10) xor ($childCode === 10),
                "Exactly one process must book (parent={$parentCode}, child={$childCode})."
            );
            $this->assertSame(
                1,
                Reservation::whereIn('idempotency_key', ['race-'.$uniq.'-a', 'race-'.$uniq.'-b'])->count()
            );
        } finally {
            Reservation::whereIn('idempotency_key', ['race-'.$uniq.'-a', 'race-'.$uniq.'-b'])->delete();
            $table->delete();
            $area->delete();
        }
    }
}
