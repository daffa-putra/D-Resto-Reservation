@extends('layouts.public')

@section('title', 'Date, Time & Guests · Step 1 · D’RESTO')

@section('content')
<section class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 md:pt-14 pb-10">
    <p class="eyebrow">Reservation</p>
    <h1 class="font-display text-3xl md:text-4xl text-cream mt-2">Date, time &amp; guests</h1>
    <p class="lead text-sm mt-2">First, tell us when you are coming and how many seats to prepare.</p>
    @include('reservation._progress', ['current' => 1])

    <form method="POST" action="{{ route('reservation.step1') }}" class="card-lux p-5 md:p-6 mt-6 space-y-5" x-data="{ guests: {{ (int) old('guests', $draft['guests'] ?? 2) }} }">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label-lux" for="date">Reservation date</label>
                <input id="date" type="date" name="date" class="input-lux" value="{{ old('date', $draft['date'] ?? '') }}" min="{{ now('Asia/Kuala_Lumpur')->format('Y-m-d') }}" max="{{ now('Asia/Kuala_Lumpur')->addDays(90)->format('Y-m-d') }}" required @error('date') aria-invalid="true" aria-describedby="date-error" @enderror>
                @error('date')<p id="date-error" class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label-lux" for="start_time">Start time <span class="text-muted font-normal">(from {{ $open }})</span></label>
                <input id="start_time" type="time" name="start_time" class="input-lux" value="{{ old('start_time', $draft['start_time'] ?? '') }}" min="{{ $open }}" max="{{ $close }}" step="1800" required @error('start_time') aria-invalid="true" aria-describedby="start-time-error" @enderror>
                @error('start_time')<p id="start-time-error" class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label-lux" for="duration">Duration</label>
                <select id="duration" name="duration" class="input-lux" required>
                    @foreach($durations as $d)
                        @php
                            $h = intdiv($d, 60);
                            $m = $d % 60;
                            $durationLabel = $h > 0 ? $h.($h === 1 ? ' hour' : ' hours').($m ? ' '.$m.' min' : '') : $m.' min';
                        @endphp
                        <option value="{{ $d }}" @selected((int) old('duration', $draft['duration'] ?? 120) === $d)>{{ $durationLabel }}</option>
                    @endforeach
                </select>
                @error('duration')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label-lux" for="guests">Guests <span class="text-muted font-normal">(up to {{ $maxGuests }})</span></label>
                <div class="flex items-stretch gap-2">
                    <button type="button" class="guest-stepper-btn" aria-label="Reduce guests by one"
                        @click="guests = Math.max(1, (parseInt(guests) || 1) - 1)"
                        :disabled="(parseInt(guests) || 1) <= 1">−</button>
                    <input id="guests" type="number" name="guests" class="input-lux text-center tabular-nums" x-model.number="guests" value="{{ old('guests', $draft['guests'] ?? 2) }}" min="1" max="{{ $maxGuests }}" step="1" inputmode="numeric" required @error('guests') aria-invalid="true" aria-describedby="guests-error" @enderror>
                    <button type="button" class="guest-stepper-btn" aria-label="Add one guest"
                        @click="guests = Math.min({{ $maxGuests }}, (parseInt(guests) || 0) + 1)"
                        :disabled="(parseInt(guests) || 0) >= {{ $maxGuests }}">+</button>
                </div>
                @error('guests')<p id="guests-error" class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="rounded-lg border border-gold/25 bg-gold/5 p-4 text-sm">
            <p class="font-medium" :class="guests > {{ $largestTable }} ? 'text-gold-light' : 'text-cream/85'">
                <span x-show="guests > {{ $largestTable }}" x-cloak>Large group? We will arrange it.</span>
                <span x-show="guests <= {{ $largestTable }}">Group seating preference</span>
            </p>
            <p class="text-muted text-sm mt-1" x-show="guests > {{ $largestTable }}" x-cloak>For <span class="font-semibold text-cream" x-text="guests"></span> guests our largest single table ({{ $largestTable }} seats) is not enough — we will combine tables or reserve a dedicated area for you, subject to confirmation.</p>
                <label class="mt-3 flex items-start gap-3 text-sm text-cream/90 cursor-pointer">
                    <input type="checkbox" name="group_requested" value="1" class="check-lux mt-1" @checked((bool) old('group_requested', $draft['group_requested'] ?? false))>
                    <span>Arrange combined tables or a dedicated area for my group <span class="text-muted" x-show="guests > {{ $largestTable }}" x-cloak>(recommended)</span></span>
                </label>
        </div>
        <p class="field-hint">Open daily {{ $open }}–{{ $close }}. Your visit must end by {{ $close }}. Availability is checked live in step 4 and again at confirmation.</p>
        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-1">
            <button type="submit" class="btn-gold w-full sm:w-auto">Continue to Package</button>
        </div>
    </form>
</section>
@endsection
