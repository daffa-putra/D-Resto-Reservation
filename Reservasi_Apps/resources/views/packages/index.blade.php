@extends('layouts.public')

@section('title', 'Packages · D’RESTO')

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 md:pt-16">
    <p class="eyebrow">Dining packages</p>
    <h1 class="font-display text-4xl md:text-5xl text-cream mt-2">Celebrate in gold</h1>
    <p class="text-muted text-sm md:text-base mt-2 max-w-2xl">Fixed, honest pricing in MYR. The total at confirmation is calculated from these exact figures — no hidden extras.</p>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    @forelse($packages as $package)
        <article class="card-lux overflow-hidden flex flex-col">
            <x-menu-photo :src="$package->cover_path" :alt="$package->name" :name="$package->name" />
            <div class="p-5 flex flex-col flex-1">
                <h2 class="font-display text-xl text-cream leading-snug">{{ $package->name }}</h2>
                <p class="text-gold font-semibold mt-1.5">RM {{ number_format($package->price, 2) }} <span class="text-xs text-muted font-normal">· {{ $package->guest_range }}</span></p>
                <p class="text-muted text-sm mt-2 clamp-3">{{ $package->description }}</p>
                <dl class="mt-4 space-y-1.5 text-sm">
                    <div class="flex gap-3"><dt class="text-gold w-20 shrink-0 font-medium">Guests</dt><dd class="text-cream/90">{{ $package->guest_range }} persons</dd></div>
                    @if($package->inclusions)
                        <div class="flex gap-3"><dt class="text-gold w-20 shrink-0 font-medium">Includes</dt><dd class="text-cream/90 clamp-2">{{ $package->inclusions }}</dd></div>
                    @endif
                </dl>
                @if($package->addons->where('is_active', true)->isNotEmpty())
                    <div class="mt-4 pt-4 border-t border-gold/15">
                        <h3 class="text-sm font-semibold text-cream">Optional add-ons</h3>
                        <ul class="mt-1.5 space-y-1 text-sm">
                            @foreach($package->addons->where('is_active', true) as $addon)
                                <li class="flex justify-between gap-3 text-muted"><span>{{ $addon->name }}</span><span class="text-gold-light whitespace-nowrap">+ RM {{ number_format($addon->price, 2) }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="flex-1 min-h-5"></div>
                <div class="pt-4 border-t border-gold/15">
                    <a href="{{ route('reservation.index') }}" class="btn-gold btn-compact w-full">Reserve with this package</a>
                </div>
            </div>
        </article>
    @empty
        <div class="sm:col-span-2 lg:col-span-3"><x-empty-state title="No packages right now" hint="Celebration packages will appear here once published — meanwhile, explore the menu." /></div>
    @endforelse
</section>
<p class="text-xs text-muted/80 mt-8 text-center px-4">Package photography for illustration. Sample prices for demonstration only.</p>
@endsection
