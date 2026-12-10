@extends('layouts.public')

@section('title', 'Your Details · Step 5 · D’RESTO')

@section('content')
<section class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 md:pt-14 pb-10">
    <p class="eyebrow">Reservation</p>
    <h1 class="font-display text-3xl md:text-4xl text-cream mt-2">Your details</h1>
    <p class="lead text-sm mt-2">Where should we send the confirmation? No account needed.</p>
    @include('reservation._progress', ['current' => 5])

    <div class="card-lux p-4 md:p-5 mt-6 text-sm flex flex-wrap items-center gap-x-6 gap-y-2">
        <span class="text-muted">Visit: <span class="text-cream">{{ !empty($draft['date']) ? \Carbon\Carbon::parse($draft['date'])->format('D, d M Y') : '—' }} · {{ $draft['start_time'] ?? '—' }} · {{ $draft['guests'] ?? '—' }} {{ ($draft['guests'] ?? 0) == 1 ? 'guest' : 'guests' }}</span></span>
        <a href="{{ route('reservation.step', ['step' => 1]) }}" class="text-gold underline underline-offset-2">Edit</a>
    </div>

    <form method="POST" action="{{ route('reservation.step5') }}" class="card-lux p-5 md:p-6 mt-4 space-y-5">
        @csrf
        <div>
            <label class="label-lux" for="name">Full name *</label>
            <input id="name" name="name" type="text" class="input-lux" value="{{ old('name', $draft['name'] ?? '') }}" maxlength="100" required autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name')<p id="name-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label-lux" for="phone">Phone number *</label>
                <input id="phone" name="phone" type="tel" class="input-lux" value="{{ old('phone', $draft['phone'] ?? '') }}" maxlength="25" required autocomplete="tel" placeholder="+6012 345 6789" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                @error('phone')<p id="phone-error" class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label-lux" for="email">Email <span class="text-muted font-normal">(optional)</span></label>
                <input id="email" type="email" name="email" class="input-lux" value="{{ old('email', $draft['email'] ?? '') }}" maxlength="150" autocomplete="email" placeholder="you@example.com">
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div x-data="{ count: 0 }" x-init="count = $refs.req.value.length">
            <div class="flex items-baseline justify-between gap-3">
                <label class="label-lux" for="special_request">Special requests <span class="text-muted font-normal">(optional)</span></label>
                <span class="text-xs text-muted tabular-nums" aria-live="polite"><span x-text="count">0</span>/1000</span>
            </div>
            <textarea id="special_request" name="special_request" x-ref="req" rows="3" maxlength="1000" class="input-lux" @input="count = $event.target.value.length" placeholder="Allergies, wheelchair access, anniversary">{{ old('special_request', $draft['special_request'] ?? '') }}</textarea>
            @error('special_request')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="flex flex-col-reverse sm:flex-row sm:justify-between gap-3 pt-1">
            <a href="{{ route('reservation.step', ['step' => 4]) }}" class="btn-outline-gold sm:w-auto w-full">Back</a>
            <button type="submit" class="btn-gold sm:w-auto w-full">Continue to Summary</button>
        </div>
    </form>
</section>
@endsection
