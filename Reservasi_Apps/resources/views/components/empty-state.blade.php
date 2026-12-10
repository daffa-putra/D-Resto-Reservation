@props(['title' => 'Nothing here yet', 'hint' => '', 'icon' => null])
<div class="card-lux p-8 text-center">
    @if($icon)
        <div class="text-2xl text-gold/70" aria-hidden="true">{{ $icon }}</div>
    @endif
    <div class="font-display text-xl text-cream">{{ $title }}</div>
    @if($hint)<p class="text-muted text-sm mt-2 max-w-md mx-auto">{{ $hint }}</p>@endif
    @if(isset($action))
        <div class="mt-4 flex justify-center">{{ $action }}</div>
    @endif
</div>
