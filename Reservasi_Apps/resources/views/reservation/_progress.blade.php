{{-- Luxury 7-step reservation progress. Props: $current (1-7). --}}
@php
$steps = ['Date & Time', 'Package', 'Menu', 'Table', 'Details', 'Payment', 'Confirmation'];
$current = min(7, max(1, (int) ($current ?? 1)));
@endphp
<nav aria-label="Reservation progress" class="mt-6" x-data="{ discardOpen: false }">
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm text-muted" aria-live="polite">Step <span class="text-gold font-semibold">{{ $current }}</span> of 7 · <span class="text-cream">{{ $steps[$current - 1] }}</span></p>
        <div class="flex items-center gap-2">
            <a href="{{ route('home') }}" class="min-h-[44px] inline-flex items-center px-4 rounded-lg border border-cream/20 text-sm text-muted hover:text-cream hover:border-gold/50 transition" title="Leave this page — your draft is kept">Exit</a>
            <button type="button" @click="discardOpen = true" class="min-h-[44px] inline-flex items-center px-4 rounded-lg border border-red-400/40 text-sm text-red-300 hover:bg-red-400/10 transition" title="Delete the draft and start over">Discard</button>
        </div>
    </div>
    <ol class="mt-3 hidden sm:flex flex-wrap items-center gap-1.5">
        @foreach($steps as $i => $label)
            @php $n = $i + 1; @endphp
            <li class="flex items-center gap-1.5">
                <span @class([
                    'flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs border transition',
                    'bg-gold text-ink border-gold font-semibold' => $n === $current,
                    'border-gold/50 text-gold' => $n < $current,
                    'border-cream/15 text-muted' => $n > $current,
                ]) @if($n === $current) aria-current="step" @endif>
                    <span class="step-num" aria-hidden="true">{{ $n < $current ? '✓' : $n }}</span>
                    <span>{{ $label }}</span>
                </span>
                @if($n < 7)<span class="text-gold/40 text-xs" aria-hidden="true">›</span>@endif
            </li>
        @endforeach
    </ol>
    <div class="mt-3 sm:hidden" aria-hidden="true">
        <div class="h-1 rounded-full bg-cream/10 overflow-hidden">
            <div class="h-full bg-gold rounded-full transition-all" style="width: {{ round($current / 7 * 100) }}%"></div>
        </div>
    </div>
    <p class="text-xs text-muted mt-2">Your draft is saved automatically. Exit keeps it — Discard starts over.</p>

    {{-- Discard confirmation dialog (no native confirm()) --}}
    <div x-show="discardOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="discard-title" @keydown.escape.window="discardOpen = false">
        <div class="absolute inset-0 bg-ink/80" @click="discardOpen = false"></div>
        <div class="relative card-lux p-6 max-w-sm w-full shadow-pop" x-transition>
            <h2 id="discard-title" class="font-display text-xl text-cream">Discard this draft?</h2>
            <p class="text-sm text-muted mt-2">Your date, package and menu selections will be removed and you will start from step 1.</p>
            <div class="flex flex-col sm:flex-row gap-3 mt-5">
                <button type="button" @click="discardOpen = false" class="btn-outline-gold btn-compact flex-1" x-ref="keep">Keep Editing</button>
                <form method="POST" action="{{ route('reservation.restart') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="btn-danger btn-compact w-full">Discard Draft</button>
                </form>
            </div>
        </div>
    </div>
</nav>
