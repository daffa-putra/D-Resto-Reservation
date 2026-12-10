<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\ReservationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Group allocation concurrency. No RefreshDatabase (forked processes need
 * committed fixture rows); fixtures are clearly marked and cleaned up.
 */
class GroupConcurrencyTest extends TestCase
{
    public function test_simultaneous_group_confirms_only_one_wins(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('pcntl not available.');
        }

        $uniq = Str::random(6);
        $area = Area::create(['name' => 'RaceZone '.$uniq, 'display_order' => 99, 'is_active' => true]);
        $t1 = RestaurantTable::create([
            'table_number' => 'RG'.$uniq.'1', 'area_id' => $area->id, 'capacity' => 10,
            'x_pos' => 0, 'y_pos' => 0, 'operational_status' => 'available', 'is_active' => true,
        ]);
        $t2 = RestaurantTable::create([
            'table_number' => 'RG'.$uniq.'2', 'area_id' => $area->id, 'capacity' => 10,
            'x_pos' => 100, 'y_pos' => 0, 'operational_status' => 'available', 'is_active' => true,
        ]);
        $date = now('Asia/Kuala_Lumpur')->addDays(5)->format('Y-m-d');

        $newGroup = function () use ($area, $date, $uniq) {
            static $n = 0;
            $n++;

            return app(ReservationService::class)->create([
                'date' => $date, 'start_time' => '19:00', 'duration' => 120,
                'guests' => 15, 'package_id' => null, 'items' => [],
                'table_id' => null, 'booking_type' => 'group', 'preferred_area_id' => $area->id,
                'seating_notes' => null, 'occasion' => null,
                'name' => 'Race Host', 'phone' => '+63'.random_int(10000000, 99999999),
                'email' => null, 'special_request' => null, 'payment_method' => 'pay_at_restaurant',
            ], 'race-grp-'.$uniq.'-'.$n);
        };

        $a = $newGroup();
        $b = $newGroup();
        $svc = app(ReservationService::class);
        $svc->proposeAllocation($a, [$t1->id, $t2->id], null, null);
        $svc->proposeAllocation($b, [$t1->id, $t2->id], null, null);

        DB::disconnect();
        $pid = pcntl_fork();
        if ($pid === -1) {
            $this->fail('Could not fork test processes.');
        }

        $attempt = function (Reservation $r) {
            try {
                app(ReservationService::class)->setArrangementStatus($r, 'confirmed');

                return 10;
            } catch (ValidationException) {
                return 20;
            } catch (\Throwable) {
                return 30;
            }
        };

        if ($pid === 0) {
            exit($attempt($b->fresh()));
        }

        $parentCode = $attempt($a->fresh());
        pcntl_waitpid($pid, $status);
        $childCode = pcntl_wexitstatus($status);

        try {
            $this->assertContains($parentCode, [10, 20]);
            $this->assertContains($childCode, [10, 20]);
            $this->assertTrue(
                ($parentCode === 10) xor ($childCode === 10),
                "Exactly one confirm must win (parent={$parentCode}, child={$childCode})."
            );
            $this->assertSame(1, Reservation::whereIn('id', [$a->id, $b->id])
                ->where('arrangement_status', 'confirmed')->count());
        } finally {
            Reservation::whereIn('id', [$a->id, $b->id])->delete();
            $t1->delete();
            $t2->delete();
            $area->delete();
        }
    }
}
