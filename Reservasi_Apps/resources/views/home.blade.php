@extends('layouts.public')

@section('title', "D'RESTO · Exceptional Dining, Effortless Reservations")

@section('content')
{{-- HERO --}}
<section class="relative overflow-hidden">
    @if(file_exists(public_path('storage/restaurant/hero.jpg')))
        <img src="{{ asset('storage/restaurant/hero.jpg') }}" alt="Candle-lit D'RESTO dining hall with set tables" width="1920" height="1080" class="absolute inset-0 w-full h-full object-cover" fetchpriority="high">
    @endif
    <div class="absolute inset-0 bg-ink/70" aria-hidden="true"></div>
    <div class="absolute inset-x-0 bottom-0 h-40 bg-gradient-to-t from-ink to-transparent" aria-hidden="true"></div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24 pb-20 md:pt-36 md:pb-28 text-center">
        <p class="eyebrow">D’RESTO · Fine Dining</p>
        <h1 class="font-display text-5xl md:text-7xl mt-4 text-cream text-balance">Dinner, composed<br class="hidden sm:block"> around your evening</h1>
        <p class="text-cream/80 text-base md:text-lg max-w-2xl mx-auto mt-5 leading-relaxed">Browse the menu and celebration packages, pick your moment, and reserve a table in minutes — no account needed.</p>
        <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('reservation.index') }}" class="btn-gold">Book a Table</a>
            <a href="{{ route('menu') }}" class="btn-outline-gold">Explore Our Menu</a>
        </div>
        <dl class="mt-10 flex flex-wrap items-center justify-center gap-x-8 gap-y-2 text-sm text-cream/70">
            <div class="flex items-center gap-2"><dt class="sr-only">Dining areas</dt><dd><span class="text-gold font-display text-lg">3</span> dining areas</dd></div>
            <div class="flex items-center gap-2"><dt class="sr-only">Booking requirement</dt><dd><span class="text-gold font-display text-lg">0</span> accounts needed</dd></div>
            <div class="flex items-center gap-2"><dt class="sr-only">Availability</dt><dd><span class="text-gold font-display text-lg">✓</span> live table availability</dd></div>
        </dl>
        <p class="text-xs text-muted/80 mt-8">Ambience photo for illustration — demonstration venue, not a real outlet.</p>
    </div>
</section>

{{-- ABOUT --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16 md:mt-24 grid gap-6 lg:grid-cols-2 items-stretch">
    <div class="card-lux p-6 md:p-8">
        <p class="eyebrow">About D’Resto</p>
        <h2 class="font-display text-3xl md:text-4xl text-cream mt-2 text-balance">A calm, golden dining room</h2>
        <p class="text-muted text-sm md:text-base mt-3 leading-relaxed">One restaurant, three settings — an intimate indoor hall, a breezy garden, and private VIP rooms. Every table is bookable online with live availability.</p>
        <dl class="mt-6 space-y-3 text-sm">
            <div class="flex gap-3"><dt class="text-gold w-24 shrink-0 font-medium">Hours</dt><dd class="text-cream/90">Daily 11:00 – 23:00 · kitchen closes 22:30</dd></div>
            <div class="flex gap-3"><dt class="text-gold w-24 shrink-0 font-medium">Areas</dt><dd class="text-cream/90">Indoor · Garden · VIP rooms</dd></div>
            <div class="flex gap-3"><dt class="text-gold w-24 shrink-0 font-medium">Booking</dt><dd class="text-cream/90">Name and phone only — confirmation in minutes</dd></div>
            <div class="flex gap-3"><dt class="text-gold w-24 shrink-0 font-medium">Payment</dt><dd class="text-cream/90">Pay at the restaurant or by manual bank transfer</dd></div>
        </dl>
    </div>
    <div class="card-lux overflow-hidden min-h-64">
        @if(file_exists(public_path('storage/restaurant/hero.jpg')))
            <img src="{{ asset('storage/restaurant/hero.jpg') }}" alt="Warm light over set tables in the D'RESTO dining hall" width="1200" height="800" class="w-full h-full min-h-64 object-cover" loading="lazy">
        @else
            <div class="h-full min-h-64 flex items-center justify-center p-8"><x-empty-state title="Ambience photo coming soon" hint="Our dining room photograph will appear here." /></div>
        @endif
    </div>
</section>

{{-- FEATURED MENU --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16 md:mt-24">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <p class="eyebrow">Featured menu</p>
            <h2 class="font-display text-3xl md:text-4xl text-cream mt-2">Loved by our guests</h2>
        </div>
        <a href="{{ route('menu') }}" class="btn-outline-gold btn-compact shrink-0">View Full Menu</a>
    </div>
    @if($featuredMenus->isEmpty())
        <div class="mt-6"><x-empty-state title="Menu coming soon" hint="Our chefs are preparing something special — please check back shortly." /></div>
    @else
        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($featuredMenus as $menu)
                <article class="card-lux overflow-hidden flex flex-col">
                    <x-menu-photo :src="$menu->photo_path" :alt="$menu->name" :name="$menu->name" />
                    <div class="p-5 flex flex-col flex-1">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-display text-lg text-cream leading-snug">{{ $menu->name }}</h3>
                            <span class="text-gold font-semibold whitespace-nowrap">RM {{ number_format($menu->price, 2) }}</span>
                        </div>
                        <p class="text-xs text-gold/80 mt-1 uppercase tracking-wider">{{ $menu->category->name ?? '' }}</p>
                        <p class="text-muted text-sm mt-2 flex-1 clamp-3">{{ $menu->description }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

{{-- PACKAGES --}}
@if($packages->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16 md:mt-24">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <p class="eyebrow">Celebration packages</p>
            <h2 class="font-display text-3xl md:text-4xl text-cream mt-2">Composed for occasions</h2>
        </div>
        <a href="{{ route('packages') }}" class="btn-outline-gold btn-compact shrink-0">View All Packages</a>
    </div>
    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($packages as $package)
            <article class="card-lux overflow-hidden flex flex-col">
                <x-menu-photo :src="$package->cover_path" :alt="$package->name" :name="$package->name" />
                <div class="p-5 flex flex-col flex-1">
                    <h3 class="font-display text-lg text-cream leading-snug">{{ $package->name }}</h3>
                    <p class="text-gold font-semibold mt-1.5">RM {{ number_format($package->price, 2) }} <span class="text-xs text-muted font-normal">· {{ $package->min_guests }}–{{ $package->max_guests }} guests</span></p>
                    <p class="text-muted text-sm mt-2 flex-1 clamp-3">{{ $package->description }}</p>
                </div>
            </article>
        @endforeach
    </div>
</section>
@endif

{{-- WHY — editorial index, no cards --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16 md:mt-24">
    <p class="eyebrow">Why D’Resto</p>
    <h2 class="font-display text-3xl md:text-4xl text-cream mt-2">Designed around your table</h2>
    <dl class="mt-8 grid gap-x-8 gap-y-6 sm:grid-cols-2">
        @foreach([['01', 'Effortless booking', 'Name and phone is all it takes — your table is confirmed in minutes, no account required.'], ['02', 'Your table, your choice', 'See the dining room as it is and pick the exact table you want, with live availability.'], ['03', 'Honest pricing', 'Package and dish prices are calculated from the kitchen list — what you see is what you pay.'], ['04', 'Made for occasions', 'Romantic dinners, birthdays and family gatherings with sets composed for the moment.']] as [$no, $title, $desc])
            <div class="border-t border-gold/25 pt-4">
                <dt class="flex items-baseline gap-3"><span class="font-display text-gold/70 text-sm">{{ $no }}</span><span class="font-display text-xl text-cream">{{ $title }}</span></dt>
                <dd class="text-muted text-sm mt-1.5 leading-relaxed">{{ $desc }}</dd>
            </div>
        @endforeach
    </dl>
</section>

{{-- HOW IT WORKS — numbered timeline --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16 md:mt-24">
    <p class="eyebrow">How it works</p>
    <h2 class="font-display text-3xl md:text-4xl text-cream mt-2">Seven steps, zero queue</h2>
    <ol class="mt-8 grid gap-x-8 gap-y-6 sm:grid-cols-2 lg:grid-cols-4">
        @foreach([['1', 'Date & time', 'Pick your date, start time, duration and party size.'], ['2', 'Package', 'Optional — a celebration set for the occasion.'], ['3', 'Dishes', 'Optional — add dishes with a live subtotal.'], ['4', 'Table', 'Choose your table on the live floor plan.'], ['5', 'Details', 'Name, phone and requests — still no account.'], ['6', 'Review', 'Check every total before you commit.'], ['7', 'Confirmation', 'Keep your 8-character code to track your booking.']] as [$no, $title, $desc])
            <li class="relative pl-10">
                <span class="absolute left-0 top-0 font-display text-3xl text-gold/40" aria-hidden="true">{{ $no }}</span>
                <div class="font-medium text-cream">{{ $title }}</div>
                <p class="text-muted text-sm mt-1 leading-relaxed">{{ $desc }}</p>
            </li>
        @endforeach
    </ol>
    <div class="mt-8"><a href="{{ route('reservation.index') }}" class="btn-gold">Start Your Reservation</a></div>
</section>

{{-- REVIEWS --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16 md:mt-24">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <p class="eyebrow">Guest book</p>
            <h2 class="font-display text-3xl md:text-4xl text-cream mt-2">In our guests’ words</h2>
        </div>
        <a href="{{ route('reviews') }}" class="btn-outline-gold btn-compact shrink-0">All Reviews</a>
    </div>
    @if($reviews->isEmpty())
        <div class="mt-6"><x-empty-state title="No reviews yet" hint="Verified reviews from completed visits will appear here." /></div>
    @else
        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($reviews as $review)
                <figure class="card-lux p-5 flex flex-col">
                    <div class="text-gold tracking-widest" role="img" aria-label="Rated {{ $review->rating }} out of 5 stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', max(0, 5 - $review->rating)) }}</div>
                    <blockquote class="text-cream/90 text-sm mt-2.5 flex-1 clamp-3">“{{ $review->comment }}”</blockquote>
                    <figcaption class="text-muted text-xs mt-3">— {{ $review->reservation->customer_name ?? 'Verified guest' }}</figcaption>
                </figure>
            @endforeach
        </div>
    @endif
</section>
@endsection
