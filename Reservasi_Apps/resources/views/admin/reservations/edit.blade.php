@extends('layouts.admin')

@section('title', 'Edit '.$reservation->reservation_code.' · D’RESTO Admin')
@section('crumb', 'Reservations / '.$reservation->reservation_code.' / Edit')

@section('content')
<h1 class="font-display text-3xl text-cream">Edit booking <span class="font-mono text-gold">{{ $reservation->reservation_code }}</span></h1>
<p class="text-muted text-sm mt-1">Times revalidate against availability (this booking excluded). Totals stay frozen from booking snapshots.</p>

<form method="POST" action="{{ route('admin.reservations.update', $reservation) }}" class="card-lux p-5 md:p-6 mt-4 grid gap-4 sm:grid-cols-2 text-sm max-w-4xl">
    @csrf @method('PATCH')
    <div>
        <label class="label-lux" for="date">Date *</label>
        <input id="date" type="date" name="date" class="input-lux" value="{{ old('date', $reservation->reservation_date->format('Y-m-d')) }}" required @error('date') aria-invalid="true" @enderror>
        @error('date')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="label-lux" for="start_time">Start *</label>
            <input id="start_time" type="time" name="start_time" class="input-lux" value="{{ old('start_time', $reservation->start_at->format('H:i')) }}" step="1800" required @error('start_time') aria-invalid="true" @enderror>
            @error('start_time')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label-lux" for="duration">Duration *</label>
            <select id="duration" name="duration" class="input-lux">
                @foreach($durations as $d)
                    @php
                        $dh = intdiv($d, 60);
                        $dm = $d % 60;
                        $dLabel = $dh > 0 ? $dh.($dh === 1 ? ' hour' : ' hours').($dm ? ' '.$dm.' min' : '') : $dm.' min';
                    @endphp
                    <option value="{{ $d }}" @selected((int) old('duration', $reservation->start_at->diffInMinutes($reservation->end_at)) === $d)>{{ $dLabel }}</option>
                @endforeach
            </select>
            @error('duration')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label class="label-lux" for="guests">Guests *</label>
        <input id="guests" type="number" name="guests" class="input-lux" min="1" max="100" value="{{ old('guests', $reservation->guest_count) }}" required @error('guests') aria-invalid="true" @enderror>
        @error('guests')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="table_id">Table *</label>
        <select id="table_id" name="table_id" class="input-lux">
            @foreach($tables as $t)
                @php $st = $statuses[$t->id] ?? ['eligible' => true, 'reason' => 'available']; @endphp
                <option value="{{ $t->id }}" @selected((int) old('table_id', $reservation->restaurant_table_id) === $t->id) @disabled(!$st['eligible'] && (int) old('table_id', $reservation->restaurant_table_id) !== $t->id)>
                    {{ $t->table_number }} · {{ $t->area->name ?? '' }} · {{ $t->capacity }} seats{{ !$st['eligible'] ? ' ('.$st['reason'].')' : '' }}
                </option>
            @endforeach
        </select>
        @error('table_id')<p class="field-error">{{ $message }}</p>@enderror
        <p class="field-hint">Eligibility reflects the current slot. Changing date or time revalidates on save.</p>
    </div>
    <div>
        <label class="label-lux" for="name">Customer name *</label>
        <input id="name" name="name" type="text" class="input-lux" maxlength="100" value="{{ old('name', $reservation->customer_name) }}" required autocomplete="name" @error('name') aria-invalid="true" @enderror>
        @error('name')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="phone">Phone *</label>
        <input id="phone" name="phone" type="tel" class="input-lux" maxlength="25" value="{{ old('phone', $reservation->customer_phone) }}" required autocomplete="tel" @error('phone') aria-invalid="true" @enderror>
        @error('phone')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="email">Email <span class="text-muted font-normal">(optional)</span></label>
        <input id="email" type="email" name="email" class="input-lux" maxlength="150" value="{{ old('email', $reservation->customer_email) }}" autocomplete="email">
        @error('email')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="special_request">Special request</label>
        <textarea id="special_request" name="special_request" rows="2" maxlength="1000" class="input-lux">{{ old('special_request', $reservation->special_request) }}</textarea>
        @error('special_request')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2 flex flex-col sm:flex-row gap-2 pt-1">
        <button class="btn-gold btn-compact sm:w-auto w-full" type="submit">Save Changes</button>
        <a href="{{ route('admin.reservations.show', $reservation) }}" class="btn-outline-gold btn-compact sm:w-auto w-full text-center">Cancel</a>
    </div>
</form>
@endsection
