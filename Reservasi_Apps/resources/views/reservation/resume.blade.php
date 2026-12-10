@extends('layouts.public')

@section('title', 'Resume Reservation · D’RESTO')

@section('content')
<section class="max-w-2xl mx-auto px-4 sm:px-6 pt-10 md:pt-14 pb-10" x-data="{ discardOpen: false }">
    <p class="eyebrow">Reservation</p>
    <h1 class="font-display text-3xl md:text-4xl text-cream mt-2">Pick up where you left off?</h1>
    <p class="lead text-sm mt-2">We kept your unfinished draft. Continue from your last step, or discard it and start over.</p>

    <dl class="card-lux p-5 md:p-6 mt-6 text-sm space-y-3">
        <div class="flex justify-between gap-3">
            <dt class="text-muted">Date &amp; time</dt>
            <dd class="text-cream text-right">
                @if(!empty($draft['date'])){{ \Carbon\Carbon::parse($draft['date'])->format('D, d M Y') }} · {{ $draft['start_time'] ?? '—' }} ({{ $draft['duration'] ?? '—' }} min)@else — @endif
            </dd>
        </div>
        <div class="flex justify-between gap-3">
            <dt class="text-muted">Guests</dt>
            <dd class="text-cream">{{ $draft['guests'] ?? '—' }}</dd>
        </div>
        <div class="flex justify-between gap-3">
            <dt class="text-muted">Package</dt>
            <dd class="text-cream text-right">{{ $package?->name ?? 'No package' }}</dd>
        </div>
        <div class="flex justify-between gap-3 pt-3 border-t border-gold/15">
            <dt class="text-muted">Progress</dt>
            <dd class="text-gold">Step {{ $progress }} of 7 · continues at step {{ $nextStep }}</dd>
        </div>
    </dl>

    <div class="flex flex-col sm:flex-row gap-3 mt-6">
        <a href="{{ route('reservation.step', ['step' => $nextStep]) }}" class="btn-gold flex-1">Continue Reservation</a>
        <button type="button" @click="discardOpen = true" class="btn-outline-gold flex-1">Discard &amp; Start Over</button>
    </div>
    <p class="text-xs text-muted mt-3">Drafts are kept for the length of your session (about 2 hours). Leaving this page does not delete your draft.</p>

    <div x-show="discardOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="resume-discard-title" @keydown.escape.window="discardOpen = false">
        <div class="absolute inset-0 bg-ink/80" @click="discardOpen = false"></div>
        <div class="relative card-lux p-6 max-w-sm w-full shadow-pop" x-transition>
            <h2 id="resume-discard-title" class="font-display text-xl text-cream">Discard this draft?</h2>
            <p class="text-sm text-muted mt-2">Your saved selections will be removed and you will start from step 1.</p>
            <div class="flex flex-col sm:flex-row gap-3 mt-5">
                <button type="button" @click="discardOpen = false" class="btn-outline-gold btn-compact flex-1">Keep Editing</button>
                <form method="POST" action="{{ route('reservation.restart') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="btn-danger btn-compact w-full">Discard Draft</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
