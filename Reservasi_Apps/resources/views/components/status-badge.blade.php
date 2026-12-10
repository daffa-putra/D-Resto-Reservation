@props(['tone' => 'neutral'])

@php
$tones = [
    'pending' => 'badge badge-pending',
    'confirmed' => 'badge badge-confirmed',
    'completed' => 'badge badge-completed',
    'cancelled' => 'badge badge-cancelled',
    'paid' => 'badge badge-paid',
    'unpaid' => 'badge badge-unpaid',
    'pending_verification' => 'badge badge-unpaid',
    'attention' => 'badge badge-attention',
    'estimate' => 'badge badge-pending',
    'neutral' => 'badge badge-neutral',
];
$class = $tones[$tone] ?? $tones['neutral'];
@endphp

<span {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</span>
