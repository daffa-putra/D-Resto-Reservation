@extends('layouts.public')

@section('title', 'Reservation Confirmed · D’RESTO')

@section('content')
<section class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 md:pt-14 pb-10 text-center" x-data="{
        copied: false,
        copyFailed: false,
        copyCode() {
            const done = () => { this.copied = true; setTimeout(() => this.copied = false, 2000); };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText('{{ $reservation->reservation_code }}').then(done).catch(() => { this.copyFailed = true; });
            } else { this.copyFailed = true; }
        }
    }">
    <p class="eyebrow">Reservation</p>
    @if($reservation->isGroup())
        <h1 class="font-display text-3xl md:text-4xl text-cream mt-2">Group request received</h1>
        <p class="text-gold-light text-sm mt-2">Seating arrangement: <span class="font-medium">{{ ucwords(str_replace('_', ' ', $reservation->arrangement_status)) }}</span> — our team will review availability and confirm. Nothing is final yet.</p>
    @else
        <h1 class="font-display text-3xl md:text-4xl text-cream mt-2">Booking successful</h1>
        <p class="text-muted text-sm mt-2">Show this code when you arrive. We look forward to hosting you.</p>
    @endif

    <div class="card-lux p-6 md:p-8 mt-6">
        <p class="text-muted text-sm">Your reservation code</p>
        <p class="font-display text-4xl sm:text-5xl tracking-[0.15em] text-gold mt-2 break-all" id="res-code" tabindex="0">{{ $reservation->reservation_code }}</p>
        <button type="button" class="btn-outline-gold btn-compact mt-4"
            @click="copyCode()"
            x-text="copied ? 'Copied to Clipboard' : 'Copy Reservation Code'">Copy Reservation Code</button>
        <p x-show="copyFailed" x-cloak class="text-xs text-muted mt-2">Copy is unavailable in this browser — long-press the code above to select it manually.</p>
    </div>

    <dl class="card-lux p-5 md:p-6 mt-4 text-left text-sm grid gap-3 sm:grid-cols-2">
        <div><dt class="text-muted">Guest</dt><dd class="text-cream mt-0.5">{{ $reservation->customer_name }} · {{ $reservation->customer_phone }}</dd></div>
        <div><dt class="text-muted">Visit</dt><dd class="text-cream mt-0.5">{{ $reservation->start_at->format('D, d M Y · H:i') }}–{{ $reservation->end_at->format('H:i') }}</dd></div>
        <div><dt class="text-muted">Party / Seating</dt><dd class="text-cream mt-0.5">
            @if($reservation->isGroup())
                {{ $reservation->guest_count }} guests · Preferred: {{ $reservation->preferredArea->name ?? '—' }}
                @if($reservation->allocatedTables->isNotEmpty())
                    <br><span class="text-muted text-xs">Allocated: {{ $reservation->allocatedTables->pluck('table_number')->join(', ') }}</span>
                @endif
            @else
                {{ $reservation->guest_count }} guests · Table {{ $reservation->table->table_number }} ({{ $reservation->table->area->name ?? '' }})
            @endif
        </dd></div>
        <div><dt class="text-muted">Reservation status</dt><dd class="mt-1"><x-status-badge tone="{{ $reservation->reservation_status }}">{{ ucfirst($reservation->reservation_status) }}</x-status-badge></dd></div>
        <div><dt class="text-muted">Payment</dt><dd class="text-cream mt-0.5">{{ $reservation->payment_method === 'bank_transfer_manual' ? 'Bank transfer (manual)' : 'Pay at restaurant' }} · <span class="text-muted">{{ ucwords(str_replace('_', ' ', $reservation->payment_status)) }}</span></dd></div>
        <div><dt class="text-muted">Total</dt><dd class="text-gold font-display text-lg mt-0.5 tabular-nums">RM {{ number_format($reservation->total_amount, 2) }}</dd></div>
    </dl>

    <div class="flex flex-col sm:flex-row gap-3 justify-center mt-6">
        <a href="{{ route('reservation.check') }}" class="btn-gold">Check Booking</a>
        <a href="{{ route('home') }}" class="btn-outline-gold">Return to Home</a>
    </div>
</section>
@endsection
