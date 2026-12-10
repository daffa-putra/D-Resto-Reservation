@extends('layouts.public')

@section('title', 'Choose Your Area · Step 4 · D’RESTO')

@section('content')
<section class="max-w-5xl mx-auto px-4 sm:px-6 pt-10 md:pt-14 pb-10">
    <p class="eyebrow">Reservation</p>
    <h1 class="font-display text-3xl md:text-4xl text-cream mt-2">Choose your preferred area</h1>
    <p class="lead text-sm mt-2">Your party needs more than one table — pick the area you prefer and our team will arrange the seating.</p>
    @include('reservation._progress', ['current' => 4])

    <div class="rounded-lg border border-gold/30 bg-gold/5 p-4 md:p-5 mt-4 text-sm">
        <p class="text-gold-light font-medium">Group arrangement for {{ $draft['guests'] }} {{ $draft['guests'] == 1 ? 'guest' : 'guests' }}</p>
        @if($package)
            <p class="text-cream/85 mt-1 leading-relaxed">Your {{ $package->name }} package covers up to {{ $package->max_guests }} guests. {{ $analysis['additional_guests'] }} extra {{ $analysis['additional_guests'] == 1 ? 'seat' : 'seats' }} will be arranged.</p>
        @else
            <p class="text-cream/85 mt-1 leading-relaxed">No single table fits {{ $draft['guests'] }} guests, so our team will combine tables for you.</p>
        @endif
        <p class="text-muted text-xs mt-1.5">{{ \Carbon\Carbon::parse($draft['date'])->format('D, d M Y') }} · {{ $start->format('H:i') }}–{{ $end->format('H:i') }} · Seat counts are indicative — final seating is confirmed by our team.</p>
    </div>

    @error('preferred_area_id')
        <div class="mt-3"><x-alert tone="error">{{ $message }}</x-alert></div>
    @enderror

    <form method="POST" action="{{ route('reservation.step4') }}" class="mt-5" x-data="{ area: '{{ old('preferred_area_id', $draft['preferred_area_id'] ?? '') }}' }">
        @csrf
        <fieldset>
            <legend class="sr-only">Preferred dining area</legend>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($areas as $area)
                    <label @class(['card-lux overflow-hidden flex flex-col transition focus-within:ring-2 focus-within:ring-gold min-h-[44px]', 'opacity-60' => $area['verdict'] === 'unavailable', 'has-[:checked]:border-gold has-[:checked]:ring-2 has-[:checked]:ring-gold/60' => $area['verdict'] !== 'unavailable'])>
                        @if($area['photo'] && file_exists(public_path('storage/'.$area['photo'])))
                            <img src="{{ asset('storage/'.$area['photo']) }}" alt="{{ $area['name'] }} dining area" width="600" height="450" class="w-full aspect-[4/3] object-cover" loading="lazy">
                        @else
                            <span class="w-full aspect-[4/3] flex items-center justify-center bg-coal border-b border-gold/15 font-display text-4xl text-gold/80" aria-hidden="true">{{ strtoupper(mb_substr($area['name'], 0, 1)) }}</span>
                        @endif
                        <span class="p-4 md:p-5 flex flex-col flex-1">
                            <span class="flex items-start gap-2.5">
                                <input type="radio" name="preferred_area_id" value="{{ $area['id'] }}" x-model="area" class="mt-1 min-h-[20px] min-w-[20px] accent-gold" @checked((int) old('preferred_area_id', $draft['preferred_area_id'] ?? 0) === $area['id']) @disabled($area['verdict'] === 'unavailable')>
                                <span class="font-display text-lg text-cream leading-snug">{{ $area['name'] }}</span>
                            </span>
                            <span class="text-muted text-xs mt-1 leading-relaxed">{{ $area['description'] }}</span>
                            <span class="text-xs mt-2 text-cream/85">About {{ $area['free_seats'] }} of {{ $area['total_seats'] }} seats free at your time · {{ $area['tables'] }} tables</span>
                            @if($area['verdict'] === 'fits')
                                <span class="mt-2 self-start"><x-status-badge tone="completed">Likely fits — pending confirmation</x-status-badge></span>
                            @elseif($area['verdict'] === 'insufficient')
                                <span class="mt-2 self-start"><x-status-badge tone="pending">Tight — our team will advise</x-status-badge></span>
                            @else
                                <span class="mt-2 self-start"><x-status-badge tone="neutral">No free tables at this time</x-status-badge></span>
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="card-lux p-5 md:p-6 mt-5 space-y-4">
            <div>
                <label class="label-lux" for="occasion">Occasion <span class="text-muted font-normal">(optional)</span></label>
                <select id="occasion" name="occasion" class="input-lux">
                    @foreach(['' => 'None', 'Birthday' => 'Birthday', 'Anniversary' => 'Anniversary', 'Graduation' => 'Graduation', 'Corporate' => 'Corporate event', 'Wedding' => 'Wedding', 'Family gathering' => 'Family gathering', 'Other' => 'Other'] as $v => $label)
                        <option value="{{ $v }}" @selected(old('occasion', $draft['occasion'] ?? '') === $v)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div x-data="{ count: 0 }" x-init="count = $refs.notes.value.length">
                <div class="flex items-baseline justify-between gap-3">
                    <label class="label-lux" for="seating_notes">Seating preferences <span class="text-muted font-normal">(optional)</span></label>
                    <span class="text-xs text-muted tabular-nums" aria-live="polite"><span x-text="count">0</span>/1000</span>
                </div>
                <textarea id="seating_notes" name="seating_notes" x-ref="notes" rows="3" maxlength="1000" class="input-lux" @input="count = $event.target.value.length" placeholder="Keep family tables together, VIP preferred, wheelchair access">{{ old('seating_notes', $draft['seating_notes'] ?? '') }}</textarea>
            </div>
            <p class="field-hint">This selects a preference, not a confirmed allocation. Our team reviews feasibility and confirms.</p>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-between gap-3 mt-6">
            <a href="{{ route('reservation.step', ['step' => 3]) }}" class="btn-outline-gold sm:w-auto w-full">Back</a>
            <button type="submit" class="btn-gold sm:w-auto w-full">Continue to Details</button>
        </div>
    </form>
</section>
@endsection
