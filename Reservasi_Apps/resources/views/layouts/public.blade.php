<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="D'RESTO — Exceptional Dining, Effortless Reservations. Academic demo (CPP401).">
    <title>@yield('title', config('app.name', "D'RESTO"))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-ink text-cream">
    <a href="#main-content" class="skip-link">Skip to main content</a>
    <nav class="border-b border-gold/20 bg-ink/95 sticky top-0 z-50" x-data="{ open: false }" aria-label="Primary">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center gap-4">
                <a href="{{ route('home') }}" class="font-display text-2xl tracking-wide text-gold shrink-0">D’RESTO</a>
                <div class="hidden lg:flex items-center gap-5 text-sm whitespace-nowrap">
                    <a href="{{ route('home') }}" class="hover:text-gold {{ request()->routeIs('home') ? 'text-gold' : 'text-cream/90' }}" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
                    <a href="{{ route('menu') }}" class="hover:text-gold {{ request()->routeIs('menu') ? 'text-gold' : 'text-cream/90' }}" @if(request()->routeIs('menu')) aria-current="page" @endif>Menu</a>
                    <a href="{{ route('packages') }}" class="hover:text-gold {{ request()->routeIs('packages') ? 'text-gold' : 'text-cream/90' }}" @if(request()->routeIs('packages')) aria-current="page" @endif>Packages</a>
                    <a href="{{ route('reviews') }}" class="hover:text-gold {{ request()->routeIs('reviews') ? 'text-gold' : 'text-cream/90' }}" @if(request()->routeIs('reviews')) aria-current="page" @endif>Reviews</a>
                    <a href="{{ route('reservation.check') }}" class="hover:text-gold {{ request()->routeIs('reservation.check*') ? 'text-gold' : 'text-cream/90' }}" @if(request()->routeIs('reservation.check*')) aria-current="page" @endif>Check Booking</a>
                    <a href="{{ route('reservation.index') }}" class="btn-gold btn-compact" @if(request()->routeIs('reservation.step*', 'reservation.index')) aria-current="page" @endif>Book a Table</a>
                </div>
                <div class="lg:hidden">
                    <button @click="open = !open" class="p-2.5 min-h-[44px] min-w-[44px] rounded-md border border-gold/40 text-gold" aria-label="Toggle navigation" aria-controls="mobile-nav" :aria-expanded="open.toString()">☰</button>
                </div>
            </div>
        </div>
        <div id="mobile-nav" x-show="open" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @keydown.escape.window="open = false" class="lg:hidden border-t border-gold/20 px-4 py-3 text-sm" @click="if ($event.target.closest('a')) open = false">
            @php
            $mobileLinks = [
                ['label' => 'Home', 'href' => route('home'), 'active' => request()->routeIs('home')],
                ['label' => 'Menu', 'href' => route('menu'), 'active' => request()->routeIs('menu')],
                ['label' => 'Packages', 'href' => route('packages'), 'active' => request()->routeIs('packages')],
                ['label' => 'Reviews', 'href' => route('reviews'), 'active' => request()->routeIs('reviews')],
                ['label' => 'Check Booking', 'href' => route('reservation.check'), 'active' => request()->routeIs('reservation.check*')],
            ];
            @endphp
            @foreach($mobileLinks as $link)
                <a href="{{ $link['href'] }}" @class(['block rounded-lg px-3 py-2.5 min-h-[44px] flex items-center', 'text-gold bg-gold/10 font-semibold' => $link['active'], 'text-cream hover:bg-gold/5 hover:text-gold' => !$link['active']]) @if($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
            @endforeach
            <a href="{{ route('reservation.index') }}" class="btn-gold w-full mt-2">Book a Table</a>
        </div>
    </nav>
    <main id="main-content">@yield('content')</main>
    <footer class="mt-20 border-t border-gold/15 bg-coal">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-4 text-sm">
            <div>
                <div class="font-display text-xl text-gold">D’RESTO</div>
                <p class="text-muted mt-3 leading-relaxed">An intimate dining room with garden and VIP spaces. Reserve online in minutes — no account needed.</p>
                <a href="{{ route('reservation.index') }}" class="btn-outline-gold btn-compact mt-4">Book a Table</a>
            </div>
            <nav aria-label="Footer">
                <div class="text-cream font-semibold">Explore</div>
                <div class="mt-3 space-y-2.5">
                    <a href="{{ route('home') }}" class="block text-muted hover:text-gold">Home</a>
                    <a href="{{ route('menu') }}" class="block text-muted hover:text-gold">Menu</a>
                    <a href="{{ route('packages') }}" class="block text-muted hover:text-gold">Packages</a>
                    <a href="{{ route('reviews') }}" class="block text-muted hover:text-gold">Reviews</a>
                    <a href="{{ route('reservation.check') }}" class="block text-muted hover:text-gold">Check Booking</a>
                </div>
            </nav>
            <div>
                <div class="text-cream font-semibold">Visit</div>
                <p class="text-muted mt-3 leading-relaxed">Daily 11:00 – 23:00<br>Kitchen closes 22:30<br>Indoor · Garden · VIP rooms</p>
            </div>
            <div>
                <div class="text-cream font-semibold">Contact</div>
                <p class="text-muted mt-3 leading-relaxed"><a href="mailto:admin@dresto.local" class="hover:text-gold">admin@dresto.local</a><br>One outlet · demo venue<br><span class="text-xs">Photos: Pexels license, local demo files.</span></p>
            </div>
        </div>
        <div class="border-t border-gold/10 py-4 text-center text-xs text-muted px-4">© {{ date('Y') }} D’RESTO · Demonstration website — not a real restaurant. No online payments.</div>
    </footer>
</body>
</html>
