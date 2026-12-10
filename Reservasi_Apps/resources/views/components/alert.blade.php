@props(['tone' => 'info', 'dismissible' => true])

@php
$tones = [
    'success' => 'alert alert-success',
    'error' => 'alert alert-error',
    'info' => 'alert alert-info',
];
$class = $tones[$tone] ?? $tones['info'];
$role = $tone === 'error' ? 'alert' : 'status';
@endphp

<div {{ $attributes->merge(['class' => $class]) }} role="{{ $role }}" x-data="{ show: true }" x-show="show" x-cloak>
    <div class="flex-1 min-w-0">{{ $slot }}</div>
    @if($dismissible)
        <button type="button" @click="show = false" class="shrink-0 rounded-md px-2 py-1 text-current opacity-70 hover:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold" aria-label="Dismiss notification">✕</button>
    @endif
</div>
