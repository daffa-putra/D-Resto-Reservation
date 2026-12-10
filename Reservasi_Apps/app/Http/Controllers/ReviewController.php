<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Reservation;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * Phase 2: read-only list of approved reviews.
     * Phase 4: submission for completed reservations (moderated).
     */
    public function index(): View
    {
        return view('reviews.index', [
            'reviews' => Review::with('reservation')
                ->where('is_approved', true)
                ->latest()
                ->paginate(9),
        ]);
    }

    public function store(StoreReviewRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $reservation = Reservation::where('reservation_code', Str::upper(trim($data['code'])))
            ->where('customer_phone', trim($data['phone']))
            ->first();

        if (! $reservation || $reservation->reservation_status !== 'completed') {
            return back()->withInput($request->only('code'))
                ->withErrors(['code' => 'No completed reservation matches that code and phone number.']);
        }

        if ($reservation->review()->exists()) {
            return back()->withInput($request->only('code'))
                ->withErrors(['code' => 'A review has already been submitted for this reservation.']);
        }

        Review::create([
            'reservation_id' => $reservation->id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
            'is_approved' => false,
        ]);

        return back()->with('success', 'Thank you! Your review was submitted and awaits moderation.');
    }
}
