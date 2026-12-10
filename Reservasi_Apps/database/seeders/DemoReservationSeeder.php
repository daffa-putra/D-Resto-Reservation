<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\ReservationCodeService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoReservationSeeder extends Seeder
{
    public function run(): void
    {
        $codeService = new ReservationCodeService;

        $demos = [
            [
                'key' => 'DEMO-PENDING-1',
                'customer_name' => 'Demo Pending',
                'customer_phone' => '+60120000001',
                'guest_count' => 2,
                'days_offset' => 2,
                'status' => Reservation::STATUS_PENDING,
                'payment_status' => 'unpaid',
                'table' => 'T1',
            ],
            [
                'key' => 'DEMO-CONFIRMED-1',
                'customer_name' => 'Demo Confirmed',
                'customer_phone' => '+60120000002',
                'guest_count' => 4,
                'days_offset' => 3,
                'status' => Reservation::STATUS_CONFIRMED,
                'payment_status' => 'pending_verification',
                'table' => 'T3',
            ],
            [
                'key' => 'DEMO-COMPLETED-1',
                'customer_name' => 'Demo Completed',
                'customer_phone' => '+60120000003',
                'guest_count' => 2,
                'days_offset' => -5,
                'status' => Reservation::STATUS_COMPLETED,
                'payment_status' => 'paid',
                'table' => 'T2',
            ],
        ];

        foreach ($demos as $demo) {
            $table = RestaurantTable::where('table_number', $demo['table'])->first();
            if (! $table) {
                continue;
            }

            $date = Carbon::now('Asia/Kuala_Lumpur')->addDays($demo['days_offset'])->startOfDay();
            $start = $date->copy()->setTime(19, 0);
            $end = $start->copy()->addHours(2);

            $existing = Reservation::where('customer_phone', $demo['customer_phone'])
                ->where('reservation_status', $demo['status'])
                ->first();

            $code = $existing?->reservation_code ?? $codeService->generate();

            $reservation = Reservation::updateOrCreate(
                ['customer_phone' => $demo['customer_phone'], 'reservation_status' => $demo['status']],
                [
                    'reservation_code' => $code,
                    'customer_name' => $demo['customer_name'],
                    'customer_email' => null,
                    'guest_count' => $demo['guest_count'],
                    'reservation_date' => $start->toDateString(),
                    'start_at' => $start,
                    'end_at' => $end,
                    'restaurant_table_id' => $table->id,
                    'package_id' => null,
                    'special_request' => 'DEMO data — '.$demo['key'],
                    'reservation_status' => $demo['status'],
                    'payment_method' => 'pay_at_restaurant',
                    'payment_status' => $demo['payment_status'],
                    'subtotal' => 0,
                    'total_amount' => 0,
                ]
            );

            if ($demo['status'] === Reservation::STATUS_COMPLETED && $reservation->items()->count() === 0) {
                $menu = Menu::where('name', 'Nasi Goreng')->first();
                if ($menu) {
                    $reservation->items()->create([
                        'menu_id' => $menu->id,
                        'menu_name_snapshot' => $menu->name,
                        'unit_price_snapshot' => $menu->price,
                        'quantity' => 2,
                        'subtotal' => $menu->price * 2,
                    ]);
                    $reservation->update([
                        'subtotal' => $menu->price * 2,
                        'total_amount' => $menu->price * 2,
                    ]);
                }
            }
        }
    }
}
