@extends('layouts.public')

@section('title', 'Check Booking · D’RESTO')

@section('content')
<section class="max-w-xl mx-auto px-4 sm:px-6 pt-10 md:pt-14 pb-10">
    <p class="eyebrow">Tracking</p>
    <h1 class="font-display text-3xl md:text-4xl text-cream mt-2">Check booking</h1>
    <p class="lead text-sm mt-2">Enter the 8-character code from your confirmation plus the phone number used at booking.</p>

    <form method="POST" action="{{ route('reservation.check.result') }}" class="card-lux p-5 md:p-6 mt-6 space-y-5">
        @csrf
        <div>
            <label class="label-lux" for="code">Booking code</label>
            <input id="code" name="code" class="input-lux uppercase tracking-[0.2em] font-display text-lg" value="{{ old('code') }}" maxlength="8" minlength="8" pattern="[A-Z0-9]{8}" inputmode="text" autocapitalize="characters" autocomplete="off" spellcheck="false" required placeholder="XXXXXXXX" aria-describedby="code-hint" @error('code') aria-invalid="true" @enderror>
            <p id="code-hint" class="field-hint">8 letters or digits, as shown on your confirmation.</p>
            @error('code')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label-lux" for="phone">Phone number used at booking</label>
            <input id="phone" name="phone" type="tel" class="input-lux" maxlength="25" required autocomplete="tel" value="{{ old('phone') }}" placeholder="+6012 345 6789" @error('phone') aria-invalid="true" @enderror>
            @error('phone')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn-gold w-full">Look Up Booking</button>
    </form>
</section>
@endsection
