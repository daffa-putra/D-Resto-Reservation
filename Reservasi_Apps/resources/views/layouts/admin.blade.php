<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin · '.config('app.name'))</title>
    <link rel="stylesheet" href="{{ asset('spark/libs/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('spark/libs/bootstrap-icons/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('spark/libs/apexcharts/apexcharts.css') }}">
    <link rel="stylesheet" href="{{ asset('spark/libs/flatpickr/flatpickr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('spark/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('spark/css/dresto-spark.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<a href="#admin-content" class="skip-link">Skip to main content</a>
@php
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['label' => 'Dashboard', 'icon' => 'bi-grid-fill', 'href' => route('admin.dashboard'), 'match' => ['admin.dashboard']],
    ]],
    ['title' => 'Reservation Management', 'items' => [
        ['label' => 'Reservations', 'icon' => 'bi-calendar-check', 'href' => route('admin.reservations.index'), 'match' => ['admin.reservations.*']],
        ['label' => 'Floor Plan', 'icon' => 'bi-map', 'href' => route('admin.floor-plan.edit'), 'match' => ['admin.floor-plan.*']],
        ['label' => 'Tables', 'icon' => 'bi-grid-1x2', 'href' => route('admin.tables.index'), 'match' => ['admin.tables.*']],
        ['label' => 'Areas', 'icon' => 'bi-layers', 'href' => route('admin.areas.index'), 'match' => ['admin.areas.*']],
    ]],
    ['title' => 'Menu Management', 'items' => [
        ['label' => 'Menu Items', 'icon' => 'bi-cup-hot', 'href' => route('admin.menus.index'), 'match' => ['admin.menus.*']],
        ['label' => 'Categories', 'icon' => 'bi-tags', 'href' => route('admin.categories.index'), 'match' => ['admin.categories.*']],
        ['label' => 'Packages', 'icon' => 'bi-gift', 'href' => route('admin.packages.index'), 'match' => ['admin.packages.*']],
    ]],
    ['title' => 'Guest Experience', 'items' => [
        ['label' => 'Reviews', 'icon' => 'bi-star', 'href' => route('admin.reviews.index'), 'match' => ['admin.reviews.*']],
    ]],
];
@endphp
<div class="sidebar-wrapper" id="sidebar">
    <a href="{{ route('admin.dashboard') }}" class="sidebar-brand">
        <i class="bi bi-asterisk"></i>
        <span>D’RESTO</span>
    </a>
    <div class="flex-grow-1 overflow-y-auto">
        @foreach($navGroups as $group)
            <div class="sidebar-menu-section">
                <div class="sidebar-menu-title">{{ $group['title'] }}</div>
                <ul class="sidebar-menu-list">
                    @foreach($group['items'] as $item)
                        @php $active = collect($item['match'])->contains(fn ($p) => request()->routeIs($p)); @endphp
                        <li class="sidebar-menu-item">
                            <a href="{{ $item['href'] }}" class="sidebar-menu-link{{ $active ? ' active' : '' }}" @if($active) aria-current="page" @endif>
                                <i class="bi {{ $item['icon'] }}"></i>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
    <div class="sidebar-profile">
        <span class="sidebar-profile-img d-flex align-items-center justify-content-center fw-bold" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
        <div class="sidebar-profile-info">
            <div class="sidebar-profile-name">{{ auth()->user()->name ?? 'Administrator' }}</div>
            <div class="sidebar-profile-email">{{ auth()->user()->role ?? 'admin' }}</div>
        </div>
    </div>
</div>

<div class="main-wrapper" x-data="{ logoutOpen: false }">
    <header class="navbar-custom">
        <div class="navbar-left">
            <button class="btn-desktop-toggle d-none d-xl-flex align-items-center justify-content-center me-3" id="desktop-sidebar-toggle" aria-label="Minimize sidebar">
                <i class="bi bi-chevron-bar-left"></i>
            </button>
            <button class="sidebar-toggle-btn me-2" id="sidebar-toggle" aria-label="Toggle navigation">
                <i class="bi bi-list"></i>
            </button>
            <div class="dropdown ms-2">
                <button class="btn-quick-action dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="quick-actions-dropdown">
                    <i class="bi bi-plus-lg"></i>
                    <span>Create</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-quick-action" aria-labelledby="quick-actions-dropdown">
                    <li class="dropdown-header">Quick Action Shortcuts</li>
                    <li><a class="dropdown-item" href="{{ route('admin.menus.create') }}"><i class="bi bi-cup-hot"></i> New Menu Item</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.tables.create') }}"><i class="bi bi-grid-1x2"></i> New Table</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.packages.create') }}"><i class="bi bi-gift"></i> New Package</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('admin.floor-plan.edit') }}"><i class="bi bi-map"></i> Floor Plan Editor</a></li>
                </ul>
            </div>
        </div>
        <form class="navbar-search-wrapper" role="search" method="GET" action="{{ route('admin.reservations.index') }}">
            <input type="search" name="q" value="{{ request('q') }}" class="navbar-search-input" placeholder="Search code, name or phone…" aria-label="Search reservations" id="main-search">
            <button class="navbar-search-btn" aria-label="Search"><i class="bi bi-search"></i></button>
        </form>
        <div class="navbar-actions">
            <button class="navbar-action-btn me-1" aria-label="Toggle fullscreen" id="btn-fullscreen">
                <i class="bi bi-arrows-fullscreen"></i>
            </button>
            <div class="dropdown">
                <button class="navbar-action-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="btn-notifications" data-bs-auto-close="outside" aria-label="Pending booking notifications">
                    <i class="bi bi-bell"></i>
                    @if(($adminPendingCount ?? 0) > 0)<span class="navbar-action-badge"></span>@endif
                </button>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-notification p-0" aria-labelledby="btn-notifications">
                    <div class="notification-header">
                        <h6 class="notification-title">Pending Bookings</h6>
                        <a class="btn-clear-all" href="{{ route('admin.reservations.index', ['status' => 'pending']) }}">View all</a>
                    </div>
                    <div class="notification-list">
                        <div class="notification-item">
                            <div class="notification-icon" style="background:rgba(212,175,55,.15);color:#d4af37"><i class="bi bi-calendar-check"></i></div>
                            <div class="notification-content">
                                <p class="notification-text">{{ $adminPendingCount ?? 0 }} booking(s) waiting for review</p>
                                <span class="notification-time">Open the list to confirm or arrange seating</span>
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('admin.reservations.index', ['status' => 'pending']) }}" class="notification-footer">View All Pending</a>
                </div>
            </div>
            <div class="dropdown ms-2">
                <button class="navbar-profile-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="profile-dropdown">
                    <span class="navbar-profile-img d-flex align-items-center justify-content-center fw-bold" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
                    <span class="navbar-profile-name d-none d-md-inline">{{ auth()->user()->name ?? 'Administrator' }}</span>
                    <i class="bi bi-chevron-down navbar-profile-caret"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-profile" aria-labelledby="profile-dropdown">
                    <li class="dropdown-header">Signed in as {{ auth()->user()->role ?? 'admin' }}</li>
                    <li><a class="dropdown-item" href="{{ route('home') }}"><i class="bi bi-house"></i> View Public Site</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><button type="button" class="dropdown-item text-danger" @click="logoutOpen = true"><i class="bi bi-box-arrow-right"></i> Logout</button></li>
                </ul>
            </div>
        </div>
    </header>

    <main id="admin-content">
        <nav class="text-sm mb-3" aria-label="Breadcrumb" style="color:var(--text-muted-green)"><span>@yield('crumb', 'Administration')</span></nav>
        @if(session('success'))
            <div class="mb-4"><x-alert tone="success">{{ session('success') }}</x-alert></div>
        @endif
        @if($errors->any())
            <div class="mb-4"><x-alert tone="error"><span class="font-medium">Please fix the following:</span><ul class="list-disc ml-5 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-alert></div>
        @endif
        @yield('content')
        <footer class="footer-custom">
            <div class="footer-left">
                <span class="footer-logo"><i class="bi bi-asterisk"></i> D’RESTO Admin</span>
                <span class="footer-separator">|</span>
                <span class="footer-copy">&copy; {{ date('Y') }} Made with <i class="bi bi-heart-fill footer-heart" style="color:#d4af37"></i> by <a href="https://sparkadminpro.gumroad.com/" target="_blank" rel="noopener">Spark Admin</a> • Distributed by <a href="https://www.themewagon.com/" target="_blank" rel="noopener">ThemeWagon</a></span>
            </div>
            <div class="footer-right">
                <ul class="footer-links">
                    <li><a href="{{ route('admin.dashboard') }}" class="footer-link">Overview</a></li>
                    <li><a href="{{ route('admin.reservations.index') }}" class="footer-link">Reservations</a></li>
                    <li><a href="{{ route('admin.floor-plan.edit') }}" class="footer-link">Floor Plan</a></li>
                    <li><a href="{{ route('admin.reviews.index') }}" class="footer-link">Reviews <span class="status-dot"></span></a></li>
                </ul>
            </div>
        </footer>
    </main>

    <div x-show="logoutOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="logout-title" @keydown.escape.window="logoutOpen = false" style="z-index:1060">
        <div class="absolute inset-0 bg-ink/80" @click="logoutOpen = false"></div>
        <div class="relative card-lux p-6 max-w-sm w-full shadow-pop" x-transition>
            <h2 id="logout-title" class="font-display text-xl text-cream">Log out?</h2>
            <p class="text-sm text-muted mt-2">You will need your admin credentials to sign back in.</p>
            <div class="flex flex-col sm:flex-row gap-3 mt-5">
                <button type="button" @click="logoutOpen = false" class="btn-outline-gold btn-compact flex-1">Stay Signed In</button>
                <form method="POST" action="{{ route('logout') }}" class="flex-1">@csrf<button class="btn-danger btn-compact w-full">Log Out</button></form>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('spark/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('spark/js/dresto-admin-shell.js') }}"></script>
@stack('scripts')
</body>
</html>
