<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'approval' => ['nullable', 'string', 'in:approved,pending'],
        ]);

        $reviews = Review::with('reservation')
            ->when(($filters['approval'] ?? null) === 'approved', fn ($q) => $q->where('is_approved', true))
            ->when(($filters['approval'] ?? null) === 'pending', fn ($q) => $q->where('is_approved', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.reviews.index', ['reviews' => $reviews, 'filters' => $filters]);
    }

    public function approve(Review $review): RedirectResponse
    {
        $review->update(['is_approved' => true]);

        return back()->with('success', 'Review approved and now visible publicly.');
    }

    public function hide(Review $review): RedirectResponse
    {
        $review->update(['is_approved' => false]);

        return back()->with('success', 'Review hidden from public view.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return redirect()->route('admin.reviews.index')->with('success', 'Review deleted.');
    }
}
