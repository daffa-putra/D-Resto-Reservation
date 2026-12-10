@extends('layouts.admin')

@section('title', 'Reviews · D’RESTO Admin')
@section('crumb', 'Reviews')

@section('content')
<div x-data="{ confirmOpen: false, confirmTitle: '', confirmMessage: '', confirmLabel: 'Confirm', confirmAction: '', confirmMethod: 'PATCH', confirmExtra: null }">
<div class="flex items-center justify-between gap-3 flex-wrap">
    <div>
        <h1 class="font-display text-3xl text-cream">Customer Reviews</h1>
        <p class="text-muted text-sm mt-1">Moderate guest feedback. Only approved reviews appear publicly.</p>
    </div>
</div>

<form method="GET" action="{{ route('admin.reviews.index') }}" class="card-lux p-4 mt-4 flex flex-col sm:flex-row gap-2 text-sm max-w-2xl">
    <select name="approval" class="input-lux sm:max-w-xs" aria-label="Filter by approval">
        <option value="">All reviews</option>
        <option value="approved" @selected(($filters['approval'] ?? '') === 'approved')>Approved (public)</option>
        <option value="pending" @selected(($filters['approval'] ?? '') === 'pending')>Pending moderation</option>
    </select>
    <div class="flex flex-col sm:flex-row gap-2">
        <button class="btn-gold btn-compact sm:w-auto w-full" type="submit">Filter</button>
        <a href="{{ route('admin.reviews.index') }}" class="btn-outline-gold btn-compact sm:w-auto w-full text-center">Clear</a>
    </div>
</form>

<div class="card-lux mt-4 overflow-x-auto">
    @if($reviews->isEmpty())
        <div class="p-4"><x-empty-state title="No reviews" hint="Guest reviews from completed visits will appear here." /></div>
    @else
        <table class="table-lux min-w-[760px]" aria-label="Customer reviews with moderation actions">
            <thead><tr>
                <th scope="col">Rating</th><th scope="col">Comment</th><th scope="col">Booking</th><th scope="col">Status</th><th scope="col">Actions</th>
            </tr></thead>
            <tbody>
                @foreach($reviews as $r)
                    <tr>
                        <td class="whitespace-nowrap"><span class="text-gold tracking-widest" role="img" aria-label="Rated {{ $r->rating }} out of 5">{{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', max(0, 5 - $r->rating)) }}</span></td>
                        <td class="text-cream/90 max-w-xs"><span class="clamp-3 block">{{ $r->comment ?? '—' }}</span><br><span class="text-muted text-xs tabular-nums">{{ $r->created_at->format('d M Y') }}</span></td>
                        <td><a href="{{ route('admin.reservations.show', $r->reservation) }}" class="font-mono text-gold hover:underline">{{ $r->reservation->reservation_code ?? '—' }}</a></td>
                        <td>@if($r->is_approved)<x-status-badge tone="completed">Approved</x-status-badge>@else<x-status-badge tone="pending">Pending</x-status-badge>@endif</td>
                        <td class="text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1.5">
                                @if(!$r->is_approved)
                                    <form method="POST" action="{{ route('admin.reviews.approve', $r) }}" class="inline">@csrf @method('PATCH')
                                        <button class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-emerald-400/40 text-xs text-emerald-300 hover:bg-emerald-400/10 transition font-medium">Approve</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.reviews.hide', $r) }}" class="inline">@csrf @method('PATCH')
                                        <button class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-cream/20 text-xs text-cream/85 hover:border-gold/50 hover:text-gold transition">Hide</button>
                                    </form>
                                @endif
                                <button type="button" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-red-400/40 text-xs text-red-300 hover:bg-red-400/10 transition"
                                    @click="confirmTitle = 'Delete this review?'; confirmMessage = 'The guest feedback is removed permanently.'; confirmLabel = 'Delete Review'; confirmAction = '{{ route('admin.reviews.destroy', $r) }}'; confirmMethod = 'DELETE'; confirmExtra = null; confirmOpen = true">Delete</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $reviews->links() }}</div>
    @endif
</div>
@include('admin._confirm-dialog')
</div>
@endsection
