@props(['active' => false])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2.5 border-l-2 border-gold text-start text-base font-medium text-gold bg-gold/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gold transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2.5 border-l-2 border-transparent text-start text-base font-medium text-cream/75 hover:text-gold hover:bg-gold/5 hover:border-gold/30 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gold transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
