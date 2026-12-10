@extends('layouts.public')

@section('title', 'Menu · D’RESTO')

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 md:pt-16">
    <p class="eyebrow">Our menu</p>
    <h1 class="font-display text-4xl md:text-5xl text-cream mt-2">Eat with your eyes first</h1>
    <p class="text-muted text-sm md:text-base mt-2 max-w-2xl">Every dish is cooked to order. Prices in MYR, calculated exactly as listed — no surprises at the table.</p>

    <form method="GET" action="{{ route('menu') }}" class="mt-6 flex flex-col sm:flex-row gap-3" role="search">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search dishes… (e.g. salmon, pasta)" class="input-lux sm:max-w-xs" aria-label="Search dishes" autocomplete="off">
        @if(!is_null($activeCategory))
            <input type="hidden" name="category" value="{{ $activeCategory }}">
        @endif
        <div class="flex flex-col sm:flex-row gap-3">
            <button class="btn-gold btn-compact w-full sm:w-auto" type="submit">Search</button>
            @if($search !== '' || !is_null($activeCategory))
                <a href="{{ route('menu') }}" class="btn-outline-gold btn-compact w-full sm:w-auto">Clear</a>
            @endif
        </div>
    </form>

    <nav class="mt-5 flex flex-wrap gap-2" aria-label="Filter by category">
        <a href="{{ route('menu', array_filter(['q' => $search ?: null])) }}" @if(is_null($activeCategory)) aria-current="true" @endif
           class="px-4 py-2 min-h-[40px] inline-flex items-center rounded-full text-sm border transition focus:outline-none focus-visible:ring-2 focus-visible:ring-gold {{ is_null($activeCategory) ? 'bg-gold text-ink border-gold font-semibold' : 'border-gold/40 text-gold hover:bg-gold/10' }}">All</a>
        @foreach($categories as $category)
            <a href="{{ route('menu', array_filter(['category' => $category->id, 'q' => $search ?: null])) }}" @if($activeCategory === $category->id) aria-current="true" @endif
               class="px-4 py-2 min-h-[40px] inline-flex items-center rounded-full text-sm border transition focus:outline-none focus-visible:ring-2 focus-visible:ring-gold {{ $activeCategory === $category->id ? 'bg-gold text-ink border-gold font-semibold' : 'border-gold/40 text-gold hover:bg-gold/10' }}">{{ $category->name }}</a>
        @endforeach
    </nav>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-8" aria-live="polite">
    @if($menus->isEmpty())
        <x-empty-state title="No dishes found" hint="Try a different search term or category.">
            <x-slot name="action"><a href="{{ route('menu') }}" class="btn-outline-gold btn-compact">View Full Menu</a></x-slot>
        </x-empty-state>
    @else
        <p class="text-xs text-muted mb-4">{{ $menus->count() }} dish{{ $menus->count() === 1 ? '' : 'es' }}{{ $search !== '' ? ' for “'.$search.'”' : '' }}</p>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($menus as $menu)
                <article class="card-lux overflow-hidden flex flex-col">
                    <x-menu-photo :src="$menu->photo_path" :alt="$menu->name" :name="$menu->name" />
                    <div class="p-5 flex flex-col flex-1">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="font-display text-lg text-cream leading-snug">{{ $menu->name }}</h2>
                            <span class="text-gold font-semibold whitespace-nowrap">RM {{ number_format($menu->price, 2) }}</span>
                        </div>
                        <p class="text-xs text-gold/70 mt-1 uppercase tracking-wider">{{ $menu->category->name ?? '' }}</p>
                        <p class="text-muted text-sm mt-2 flex-1 clamp-3">{{ $menu->description }}</p>
                        <div class="mt-3">
                            @if($menu->is_available)
                                <x-status-badge tone="completed">Available</x-status-badge>
                            @else
                                <x-status-badge tone="attention">Currently unavailable</x-status-badge>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
    <p class="text-xs text-muted/80 mt-8">Dish photography for illustration. Sample prices for demonstration only.</p>
</section>
@endsection
