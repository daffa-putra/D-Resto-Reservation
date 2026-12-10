@extends('layouts.public')

@section('title', 'Reviews · D’RESTO')

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 md:pt-16">
    <p class="eyebrow">Guest book</p>
    <h1 class="font-display text-4xl md:text-5xl text-cream mt-2">Approved reviews</h1>
    <p class="text-muted text-sm md:text-base mt-2 max-w-2xl">Only moderated, approved reviews are shown. Completed a visit? Share yours below — it appears after moderation.</p>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-8">
    @if($reviews->isEmpty())
        <x-empty-state title="No reviews yet" hint="Verified reviews from completed visits will appear here." />
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($reviews as $review)
                <figure class="card-lux p-5 flex flex-col">
                    <div class="text-gold tracking-widest" role="img" aria-label="Rated {{ $review->rating }} out of 5 stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', max(0, 5 - $review->rating)) }}</div>
                    <blockquote class="text-cream/90 text-sm mt-2.5 flex-1 clamp-3">“{{ $review->comment }}”</blockquote>
                    <figcaption class="text-muted text-xs mt-3">— {{ $review->reservation->customer_name ?? 'Verified guest' }}</figcaption>
                </figure>
            @endforeach
        </div>
        <div class="mt-8">{{ $reviews->links() }}</div>
    @endif
</section>

<section class="max-w-2xl mx-auto px-4 sm:px-6 mt-12 md:mt-16" aria-labelledby="review-form-title">
    <div class="card-lux p-5 md:p-6">
        <h2 id="review-form-title" class="font-display text-2xl text-cream">Leave a review</h2>
        <p class="text-muted text-sm mt-1">For completed visits only. Verify with your booking code and phone number — one review per visit.</p>
        @if(session('success'))
            <div class="mt-4"><x-alert tone="success">{{ session('success') }}</x-alert></div>
        @endif
        <form method="POST" action="{{ route('reviews.store') }}" class="mt-5 space-y-4 text-sm" novalidate>
            @csrf
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="label-lux" for="code">Booking code *</label>
                    <input id="code" name="code" class="input-lux uppercase font-mono tracking-widest" maxlength="8" minlength="8" pattern="[A-Z0-9]{8}" inputmode="text" autocapitalize="characters" autocomplete="off" spellcheck="false" value="{{ old('code') }}" required placeholder="XXXXXXXX" aria-describedby="code-hint" @error('code') aria-invalid="true" @enderror>
                    <p id="code-hint" class="field-hint">8 characters from your confirmation.</p>
                    @error('code')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label-lux" for="phone">Booking phone *</label>
                    <input id="phone" type="tel" name="phone" class="input-lux" maxlength="25" required autocomplete="tel" value="{{ old('phone') }}" placeholder="+6012 345 6789" @error('phone') aria-invalid="true" @enderror>
                    @error('phone')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="label-lux" for="rating">Rating *</label>
                <select id="rating" name="rating" class="input-lux" required @error('rating') aria-invalid="true" @enderror>
                    <option value="" disabled @selected(old('rating') === null)>Select a rating</option>
                    @foreach([5 => '5 — Excellent', 4 => '4 — Good', 3 => '3 — Average', 2 => '2 — Poor', 1 => '1 — Needs improvement'] as $v => $label)
                        <option value="{{ $v }}" @selected((int) old('rating') === $v)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('rating')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div x-data="{ count: 0, max: 1000 }" x-init="count = $refs.c.value.length">
                <div class="flex items-baseline justify-between gap-3">
                    <label class="label-lux" for="comment">Comment <span class="text-muted font-normal">(optional)</span></label>
                    <span class="text-xs text-muted tabular-nums" aria-live="polite"><span x-text="count">0</span>/1000</span>
                </div>
                <textarea id="comment" name="comment" x-ref="c" rows="4" maxlength="1000" class="input-lux" @input="count = $event.target.value.length" placeholder="What made your evening memorable?">{{ old('comment') }}</textarea>
                @error('comment')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <button class="btn-gold w-full sm:w-auto" type="submit">Submit review</button>
        </form>
    </div>
</section>
@endsection
