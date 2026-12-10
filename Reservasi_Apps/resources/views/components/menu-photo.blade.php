@props(['src' => null, 'alt' => 'Dish photo', 'name' => 'D'])

@if($src && file_exists(public_path('storage/'.$src)))
    <img src="{{ asset('storage/'.$src) }}" alt="{{ $alt }}" width="640" height="480" loading="lazy" {{ $attributes->merge(['class' => 'w-full aspect-[4/3] object-cover']) }} />
@else
    <div {{ $attributes->merge(['class' => 'w-full aspect-[4/3] flex flex-col items-center justify-center bg-coal border-b border-gold/15']) }} role="img" aria-label="{{ $alt }} (photo coming soon)">
        <span class="font-display text-4xl text-gold/80" aria-hidden="true">{{ strtoupper(mb_substr($name, 0, 1)) }}</span>
        <span class="text-xs tracking-widest text-muted mt-1.5 px-3 text-center uppercase">{{ $alt }}</span>
    </div>
@endif
