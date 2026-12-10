@extends('layouts.public')

@section('title', 'Summary & Payment · Step 6 · D’RESTO')

@section('content')
<section class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 md:pt-14 pb-10" x-data="{ method: 'pay_at_restaurant', busy: false }">
    <p class="eyebrow">Reservation</p>
    <h1 class="font-display text-3xl md:text-4xl text-cream mt-2">Summary &amp; payment</h1>
    <p class="lead text-sm mt-2">Check everything once — totals are calculated from our price list.</p>
    @include('reservation._progress', ['current' => 6])

    <div class="card-lux p-5 md:p-6 mt-6 text-sm">
        <div class="flex items-start justify-between gap-3">
            <h2 class="font-display text-lg text-cream">Visit</h2>
            <a href="{{ route('reservation.step', ['step' => 1]) }}" class="text-gold text-xs underline underline-offset-2 shrink-0 min-h-[32px] inline-flex items-center">Edit</a>
        </div>
        <p class="text-cream mt-1">{{ $start->format('D, d M Y') }} · {{ $start->format('H:i') }}–{{ $end->format('H:i') }} ({{ $draft['duration'] }} min) · {{ $draft['guests'] }} {{ $draft['guests'] == 1 ? 'guest' : 'guests' }}</p>
        <p class="text-muted mt-0.5">Table {{ $table->table_number }} · {{ $table->area->name ?? '' }} · {{ $table->capacity }} seats <a href="{{ route('reservation.step', ['step' => 4]) }}" class="text-gold underline underline-offset-2 ml-1">Change table</a></p>

        <div class="flex items-start justify-between gap-3 mt-5 pt-5 border-t border-gold/15">
            <h2 class="font-display text-lg text-cream">Guest</h2>
            <a href="{{ route('reservation.step', ['step' => 5]) }}" class="text-gold text-xs underline underline-offset-2 shrink-0 min-h-[32px] inline-flex items-center">Edit</a>
        </div>
        <p class="text-cream mt-1">{{ $draft['name'] }} · {{ $draft['phone'] }}</p>
        @if(!empty($draft['email']))<p class="text-muted">{{ $draft['email'] }}</p>@endif
        @if(!empty($draft['special_request']))<p class="text-muted mt-1">“{{ $draft['special_request'] }}”</p>@endif

        <div class="flex items-start justify-between gap-3 mt-5 pt-5 border-t border-gold/15">
            <h2 class="font-display text-lg text-cream">Price breakdown (RM)</h2>
            <a href="{{ route('reservation.step', ['step' => 3]) }}" class="text-gold text-xs underline underline-offset-2 shrink-0 min-h-[32px] inline-flex items-center">Edit dishes</a>
        </div>
        <dl class="mt-2 space-y-1.5">
            @if($package)
                <div class="flex justify-between gap-3"><dt class="text-muted">{{ $package->name }} (package) <a href="{{ route('reservation.step', ['step' => 2]) }}" class="text-gold underline underline-offset-2 ml-1">Change</a></dt><dd class="text-cream tabular-nums">{{ number_format($packagePrice, 2) }}</dd></div>
            @endif
            @foreach($lines as $line)
                <div class="flex justify-between gap-3"><dt class="text-muted">{{ $line['name'] }} × {{ $line['qty'] }}</dt><dd class="text-cream tabular-nums">{{ number_format($line['line'], 2) }}</dd></div>
            @endforeach
            @if(empty($lines) && !$package)
                <p class="text-muted">Table-only reservation — no charges.</p>
            @endif
            <div class="flex justify-between items-baseline gap-3 pt-3 border-t border-gold/20 font-semibold"><dt class="text-cream">{{ $total > 0 ? 'Total due at the restaurant' : 'Total' }}</dt><dd class="text-gold font-display text-xl tabular-nums">RM {{ number_format($total, 2) }}</dd></div>
        </dl>
        <p class="field-hint">Calculated on the server from our price list. No service charge.</p>
    </div>

    <form method="POST" action="{{ route('reservation.confirm') }}" @submit="busy = true" class="card-lux p-5 md:p-6 mt-4 text-sm">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ $draft['idempotency_key'] }}">
        <h2 class="font-display text-lg text-cream">Payment arrangement</h2>
        <div class="mt-3 space-y-2.5" role="radiogroup" aria-label="Payment arrangement">
            <label class="flex gap-3 card-lux p-3.5 cursor-pointer transition focus-within:ring-2 focus-within:ring-gold min-h-[44px]" :class="method === 'pay_at_restaurant' && 'ring-2 ring-gold/60 border-gold'">
                <input type="radio" name="payment_method" value="pay_at_restaurant" x-model="method" class="mt-1 min-h-[20px] min-w-[20px] accent-gold">
                <span><span class="text-cream font-medium">Pay at restaurant</span><br><span class="text-muted text-xs">Nothing is charged now. Your booking stays unpaid until our team confirms it.</span></span>
            </label>
            <label class="flex gap-3 card-lux p-3.5 cursor-pointer transition focus-within:ring-2 focus-within:ring-gold min-h-[44px]" :class="method === 'bank_transfer_manual' && 'ring-2 ring-gold/60 border-gold'">
                <input type="radio" name="payment_method" value="bank_transfer_manual" x-model="method" class="mt-1 min-h-[20px] min-w-[20px] accent-gold">
                <span><span class="text-cream font-medium">Bank transfer — manual confirmation</span><br><span class="text-muted text-xs">Transfer details are arranged with the restaurant; our team verifies manually.</span></span>
            </label>
        </div>
        @error('payment_method')<p class="field-error">{{ $message }}</p>@enderror
        @if($errors->any())
            <div class="mt-3"><x-alert tone="error">@foreach($errors->all() as $err)<p>{{ $err }}</p>@endforeach</x-alert></div>
        @endif
        <div class="flex flex-col-reverse sm:flex-row sm:justify-between gap-3 mt-6">
            <a href="{{ route('reservation.step', ['step' => 5]) }}" class="btn-outline-gold sm:w-auto w-full" :class="busy && 'pointer-events-none opacity-50'">Back</a>
            <button type="submit" class="btn-gold sm:w-auto w-full" :disabled="busy" x-text="busy ? 'Booking…' : 'Confirm Booking'">Confirm Booking</button>
        </div>
    </form>
</section>
@endsection
