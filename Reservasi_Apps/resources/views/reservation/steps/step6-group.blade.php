@extends('layouts.public')

@section('title', 'Group Request Summary · Step 6 · D’RESTO')

@section('content')
<section class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 md:pt-14 pb-10" x-data="{ method: 'pay_at_restaurant', busy: false }">
    <p class="eyebrow">Reservation</p>
    <h1 class="font-display text-3xl md:text-4xl text-cream mt-2">Group request summary</h1>
    <p class="lead text-sm mt-2">Check everything once — our team reviews group requests before confirming.</p>
    @include('reservation._progress', ['current' => 6])

    <div class="rounded-lg border border-gold/30 bg-gold/5 p-4 mt-4 text-sm flex gap-3">
        <span class="text-gold font-display text-xl leading-none" aria-hidden="true">◷</span>
        <div>
            <p class="text-gold-light font-medium">Request, not a confirmation yet</p>
            <p class="text-cream/85 mt-1 leading-relaxed">Your {{ $draft['guests'] }}-guest request will be reviewed. Seating is confirmed only after we allocate tables and approve the arrangement.</p>
        </div>
    </div>

    <div class="card-lux p-5 md:p-6 mt-4 text-sm">
        <div class="flex items-start justify-between gap-3">
            <h2 class="font-display text-lg text-cream">Visit</h2>
            <a href="{{ route('reservation.step', ['step' => 1]) }}" class="text-gold text-xs underline underline-offset-2 shrink-0 min-h-[32px] inline-flex items-center">Edit</a>
        </div>
        <p class="text-cream mt-1">{{ $start->format('D, d M Y') }} · {{ $start->format('H:i') }}–{{ $end->format('H:i') }} ({{ $draft['duration'] }} min) · {{ $draft['guests'] }} guests</p>
        <p class="text-muted mt-0.5">Preferred area: {{ $area->name }} · <a href="{{ route('reservation.step', ['step' => 4]) }}" class="text-gold underline underline-offset-2 ml-1">Change area</a></p>
        @if(!empty($draft['occasion']))<p class="text-muted">Occasion: {{ $draft['occasion'] }}</p>@endif
        @if(!empty($draft['seating_notes']))<p class="text-muted mt-1">“{{ $draft['seating_notes'] }}”</p>@endif
        <p class="mt-1.5"><x-status-badge tone="pending">Pending seating arrangement</x-status-badge></p>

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
                <div class="flex justify-between gap-3"><dt class="text-muted">{{ $package->name }} (first {{ $package->max_guests }} guests) <a href="{{ route('reservation.step', ['step' => 2]) }}" class="text-gold underline underline-offset-2 ml-1">Change</a></dt><dd class="text-cream tabular-nums">{{ number_format($package->price, 2) }}</dd></div>
                @if($analysis['additional_guests'] > 0)
                    <div class="rounded-lg border border-gold/30 bg-gold/5 p-3 text-xs leading-relaxed">
                        <span class="text-gold-light font-medium">{{ $analysis['additional_guests'] }} extra {{ $analysis['additional_guests'] == 1 ? 'guest' : 'guests' }}</span>
                        <span class="text-cream/85 block mt-0.5">
                            @if(($extraMode ?? null) === 'custom') Separate dishes chosen below — charged at menu prices.
                            @else Same menu as the package — extra charge follows the package policy.
                            @endif
                        </span>
                    </div>
                    @if(!empty($quote['surcharge_label']) && ($quote['surcharge'] ?? 0) > 0)
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ $quote['surcharge_label'] }}</dt><dd class="text-cream tabular-nums">{{ number_format($quote['surcharge'], 2) }}</dd></div>
                    @endif
                @endif
            @else
                <p class="text-xs text-gold-light rounded-lg border border-gold/30 bg-gold/5 p-2.5">No package — total below comes from your chosen dishes (at least one required).</p>
            @endif
            @foreach($lines as $line)
                <div class="flex justify-between gap-3"><dt class="text-muted">{{ $line['name'] }}{{ $line['qty'] > 1 ? ' × '.$line['qty'] : '' }}</dt><dd class="text-cream tabular-nums">{{ number_format($line['line'], 2) }}</dd></div>
            @endforeach
            <div class="flex justify-between items-baseline gap-3 pt-3 border-t border-gold/20 font-semibold">
                <dt class="text-cream">{{ $quote['is_estimate'] ? 'Estimated total (pending quotation)' : 'Total' }}</dt>
                <dd class="text-gold font-display text-xl tabular-nums">RM {{ number_format($quote['total'], 2) }}</dd>
            </div>
        </dl>
        <p class="field-hint">{{ $quote['note'] }} Calculated on the server from our price list.</p>
    </div>

    <form method="POST" action="{{ route('reservation.confirm') }}" @submit="busy = true" class="card-lux p-5 md:p-6 mt-4 text-sm">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ $draft['idempotency_key'] }}">
        <h2 class="font-display text-lg text-cream">Payment arrangement</h2>
        <div class="mt-3 space-y-2.5" role="radiogroup" aria-label="Payment arrangement">
            <label class="flex gap-3 card-lux p-3.5 cursor-pointer transition focus-within:ring-2 focus-within:ring-gold min-h-[44px]" :class="method === 'pay_at_restaurant' && 'ring-2 ring-gold/60 border-gold'">
                <input type="radio" name="payment_method" value="pay_at_restaurant" x-model="method" class="mt-1 min-h-[20px] min-w-[20px] accent-gold">
                <span><span class="text-cream font-medium">Pay at restaurant</span><br><span class="text-muted text-xs">Nothing is charged now.</span></span>
            </label>
            <label class="flex gap-3 card-lux p-3.5 cursor-pointer transition focus-within:ring-2 focus-within:ring-gold min-h-[44px]" :class="method === 'bank_transfer_manual' && 'ring-2 ring-gold/60 border-gold'">
                <input type="radio" name="payment_method" value="bank_transfer_manual" x-model="method" class="mt-1 min-h-[20px] min-w-[20px] accent-gold">
                <span><span class="text-cream font-medium">Bank transfer — manual confirmation</span><br><span class="text-muted text-xs">Details are arranged with the restaurant; our team verifies manually.</span></span>
            </label>
        </div>
        @error('payment_method')<p class="field-error">{{ $message }}</p>@enderror
        <div class="flex flex-col-reverse sm:flex-row sm:justify-between gap-3 mt-6">
            <a href="{{ route('reservation.step', ['step' => 5]) }}" class="btn-outline-gold sm:w-auto w-full" :class="busy && 'pointer-events-none opacity-50'">Back</a>
            <button type="submit" class="btn-gold sm:w-auto w-full" :disabled="busy" x-text="busy ? 'Submitting…' : 'Submit Group Request'">Submit Group Request</button>
        </div>
    </form>
</section>
@endsection
