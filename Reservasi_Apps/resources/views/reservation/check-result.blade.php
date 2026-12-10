@extends('layouts.public')

@section('title', 'Booking Status · D’RESTO')

@section('content')
<section class="max-w-2xl mx-auto px-4 sm:px-6 pt-10 md:pt-14 pb-10">
    <p class="eyebrow">Tracking</p>
    <h1 class="font-display text-3xl md:text-4xl text-cream mt-2 break-all">Booking <span class="text-gold">{{ $reservation->reservation_code }}</span></h1>

    <div class="card-lux p-5 md:p-6 mt-6 text-sm space-y-3">
        <div class="flex flex-wrap items-center gap-2">
            <x-status-badge tone="{{ $reservation->reservation_status }}">{{ ucfirst($reservation->reservation_status) }}</x-status-badge>
            @if($reservation->isGroup())
                <x-status-badge tone="{{ $reservation->arrangement_status === 'confirmed' ? 'completed' : 'pending' }}">Group · {{ ucwords(str_replace('_', ' ', $reservation->arrangement_status)) }}</x-status-badge>
            @endif
        </div>
        @if($reservation->isGroup() && $reservation->arrangement_status !== 'confirmed')
            <p class="text-muted leading-relaxed">Request submitted — our team is reviewing the seating arrangement. Your seats are confirmed only after we approve it.</p>
        @endif
        @if($reservation->reservation_status === 'cancelled')
            <p class="text-muted leading-relaxed">This booking was cancelled and no longer holds a table.</p>
        @elseif($reservation->reservation_status === 'completed')
            <p class="text-muted leading-relaxed">Thank you for dining with us — you may leave a review for this completed visit.</p>
        @endif
        <dl class="grid gap-3 sm:grid-cols-2 pt-2">
            <div><dt class="text-muted">Guest</dt><dd class="text-cream mt-0.5">{{ $reservation->customer_name }}</dd></div>
            <div><dt class="text-muted">Phone</dt><dd class="text-cream mt-0.5">{{ $maskedPhone }}</dd></div>
            <div><dt class="text-muted">Visit</dt><dd class="text-cream mt-0.5">{{ $reservation->start_at->format('D, d M Y · H:i') }}–{{ $reservation->end_at->format('H:i') }}</dd></div>
            <div><dt class="text-muted">Party / Seating</dt><dd class="text-cream mt-0.5">
                @if($reservation->isGroup())
                    {{ $reservation->guest_count }} guests · Preferred: {{ $reservation->preferredArea->name ?? '—' }}
                    @if($reservation->allocatedTables->isNotEmpty())
                        <br><span class="text-muted text-xs">Allocated: {{ $reservation->allocatedTables->pluck('table_number')->join(', ') }}</span>
                    @endif
                @else
                    {{ $reservation->guest_count }} guests · Table {{ $reservation->table->table_number ?? '—' }} ({{ $reservation->table->area->name ?? '' }})
                @endif
            </dd></div>
            <div><dt class="text-muted">Payment</dt><dd class="text-cream mt-0.5">{{ ucwords(str_replace('_', ' ', $reservation->payment_status)) }}</dd></div>
            <div><dt class="text-muted">Total</dt><dd class="text-gold font-display text-lg mt-0.5 tabular-nums">RM {{ number_format($reservation->total_amount, 2) }}</dd></div>
        </dl>
        @if($reservation->package || $reservation->items->isNotEmpty())
            <div class="pt-3 border-t border-gold/15">
                @if($reservation->package)<p class="text-muted">Package: <span class="text-cream">{{ $reservation->package_snapshot['name'] ?? $reservation->package->name }}</span></p>@endif
                @foreach($reservation->items as $item)
                    <p class="text-muted mt-1">{{ $item->menu_name_snapshot }} × {{ $item->quantity }} — <span class="text-cream tabular-nums">RM {{ number_format($item->subtotal, 2) }}</span></p>
                @endforeach
            </div>
        @endif
    </div>

    <div class="flex flex-col sm:flex-row gap-3 justify-center mt-6">
        <a href="{{ route('reservation.check') }}" class="btn-outline-gold text-center">Check Another Booking</a>
        <a href="{{ route('home') }}" class="btn-gold text-center">Return to Home</a>
    </div>
</section>
@endsection
