<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $tz = config('dresto.reservation.timezone', 'Asia/Kuala_Lumpur');

        // Date-range filter (read-only presentation filter; default: today + next 7 days).
        // Restaurant bookings are overwhelmingly for future visit dates, so the
        // default window looks forward — otherwise fresh bookings never show up.
        // Invalid or reversed ranges are corrected safely, never rejected.
        $maxSpan = 93;
        $today = Carbon::now($tz)->toDateString();
        $defaultFrom = $today;
        $defaultTo = Carbon::now($tz)->addDays(7)->toDateString();

        $from = $this->parseDateOrNull($request->query('from'), $tz) ?? $defaultFrom;
        $to = $this->parseDateOrNull($request->query('to'), $tz) ?? $defaultTo;
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        if (abs(Carbon::parse($to)->diffInDays(Carbon::parse($from))) > $maxSpan) {
            $from = Carbon::parse($to)->subDays($maxSpan)->toDateString();
        }

        $inRange = fn ($q) => $q->whereDate('reservation_date', '>=', $from)
            ->whereDate('reservation_date', '<=', $to);

        // Per-day series, zero-filled so empty periods render as zeros, not gaps.
        $days = [];
        $cursor = Carbon::parse($from);
        $end = Carbon::parse($to);
        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $days[$key] = ['date' => $key, 'label' => $cursor->format('d M'), 'bookings' => 0, 'revenue' => 0.0];
            $cursor->addDay();
        }

        $bookingCounts = (clone $inRange(Reservation::query()))
            ->where('reservation_status', '!=', Reservation::STATUS_CANCELLED)
            ->selectRaw('reservation_date, count(*) as total')
            ->groupBy('reservation_date')->pluck('total', 'reservation_date');
        // Collected revenue only: staff-marked paid, never cancelled.
        // total_amount is the server-calculated order total, not cash in hand.
        $revenueSums = (clone $inRange(Reservation::query()))
            ->where('payment_status', 'paid')
            ->where('reservation_status', '!=', Reservation::STATUS_CANCELLED)
            ->selectRaw('reservation_date, sum(total_amount) as total')
            ->groupBy('reservation_date')->pluck('total', 'reservation_date');

        foreach ($bookingCounts as $date => $total) {
            if (isset($days[$date])) {
                $days[$date]['bookings'] = (int) $total;
            }
        }
        foreach ($revenueSums as $date => $total) {
            if (isset($days[$date])) {
                $days[$date]['revenue'] = round((float) $total, 2);
            }
        }
        $series = array_values($days);

        $statusMix = (clone $inRange(Reservation::query()))
            ->selectRaw('reservation_status, count(*) as total')
            ->groupBy('reservation_status')->pluck('total', 'reservation_status');

        return view('admin.dashboard', [
            'range' => [
                'from' => $from,
                'to' => $to,
                'label' => Carbon::parse($from)->format('F j, Y').' - '.Carbon::parse($to)->format('F j, Y'),
            ],
            'series' => $series,
            'bookingsInRange' => array_sum(array_column($series, 'bookings')),
            'revenueInRange' => round(array_sum(array_column($series, 'revenue')), 2),
            'pendingInRange' => (clone $inRange(Reservation::query()))
                ->where('reservation_status', Reservation::STATUS_PENDING)->count(),
            'statusMix' => $statusMix,
            'recent' => (clone $inRange(Reservation::query()))->with(['table.area'])
                ->latest()->take(8)->get(),
            // Global reference totals (all time) — labelled separately in the view.
            'todayCount' => Reservation::whereDate('reservation_date', $today)->count(),
            'pendingCount' => Reservation::where('reservation_status', 'pending')->count(),
            'confirmedCount' => Reservation::where('reservation_status', 'confirmed')->count(),
            'completedCount' => Reservation::where('reservation_status', 'completed')->count(),
            'upcoming' => Reservation::with(['table.area'])
                ->whereIn('reservation_status', ['pending', 'confirmed'])
                ->where('start_at', '>=', Carbon::now($tz))
                ->orderBy('start_at')->take(8)->get(),
        ]);
    }

    private function parseDateOrNull(?string $value, string $tz): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $value, $tz)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
