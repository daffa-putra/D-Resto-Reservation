@extends('layouts.admin')

@section('title', 'Dashboard · D’RESTO Admin')
@section('crumb', 'Dashboard')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Restaurant Dashboard</h1>
        <p class="page-subtitle">Bookings and collected revenue for the selected period. Global all-time totals are listed separately below.</p>
    </div>
    <button class="btn-date-picker" type="button" id="date-picker-trigger" aria-label="Choose date range">
        <i class="bi bi-calendar4-event"></i>
        <span id="selected-date-range">{{ $range['label'] }}</span>
        <i class="bi bi-chevron-down ms-1"></i>
    </button>
</div>

<div class="row g-4">
    <div class="col-12">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card alert-green-card">
                    <div class="position-relative z-index-2">
                        <span class="alert-green-badge">Needs review</span>
                        <div class="alert-green-date">{{ $pendingInRange }} pending</div>
                        <div class="alert-green-text">{{ $bookingsInRange }} booking{{ $bookingsInRange == 1 ? '' : 's' }} in this period</div>
                    </div>
                    <a href="{{ route('admin.reservations.index', ['status' => 'pending']) }}" class="alert-green-link z-index-2">
                        <span>Review pending bookings</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                    <svg class="alert-green-bg-shape" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <g transform="translate(50,50)">
                            <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6" fill="#D4AF37" />
                            <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6" fill="#D4AF37" transform="rotate(60)" />
                            <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6" fill="#D4AF37" transform="rotate(120)" />
                        </g>
                    </svg>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-stat d-flex flex-column justify-content-between">
                    <div>
                        <div class="card-header">
                            <span class="stat-label">Bookings · selected period</span>
                            <div class="dropdown">
                                <button class="card-more-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More options">
                                    <i class="bi bi-three-dots"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-custom">
                                    <li><a class="dropdown-item" href="{{ route('admin.reservations.index') }}"><i class="bi bi-calendar-check"></i> View all bookings</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="stat-value">{{ $bookingsInRange }}</div>
                        <div class="trend-badge" id="bookings-trend"><i class="bi bi-arrow-right"></i><span>vs earlier in period</span></div>
                    </div>
                    <div class="sparkline-container sparkline-card-footer">
                        <div id="bookings-sparkline"></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-stat d-flex flex-column justify-content-between">
                    <div>
                        <div class="card-header">
                            <span class="stat-label">Collected revenue · paid only</span>
                            <div class="dropdown">
                                <button class="card-more-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More options">
                                    <i class="bi bi-three-dots"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-custom">
                                    <li><a class="dropdown-item" href="{{ route('admin.reservations.index', ['payment' => 'paid']) }}"><i class="bi bi-wallet2"></i> View paid bookings</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="stat-value">RM {{ number_format($revenueInRange, 0) }}</div>
                        <div class="trend-badge" id="revenue-trend"><i class="bi bi-arrow-right"></i><span>vs earlier in period</span></div>
                    </div>
                    <div class="sparkline-container sparkline-card-footer">
                        <div id="revenue-sparkline"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-9 col-lg-8">
        <div class="row g-4">
            <div class="col-12">
                <div class="card mb-0">
                    <div class="card-header mb-2">
                        <h2 class="card-title">Bookings vs Collected Revenue</h2>
                        <div class="d-flex gap-3 align-items-center">
                            <div class="chart-legend-item">
                                <span class="legend-dot dot-gold"></span>
                                <span class="chart-legend-label">Bookings</span>
                            </div>
                            <div class="chart-legend-item">
                                <span class="legend-dot dot-grey"></span>
                                <span class="chart-legend-label">Revenue (RM)</span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline flex-wrap gap-2 mb-3">
                        <span class="stat-value-amount">{{ $bookingsInRange }} booking{{ $bookingsInRange == 1 ? '' : 's' }}</span>
                        <span class="chart-legend-label">RM {{ number_format($revenueInRange, 2) }} collected · {{ $range['label'] }}</span>
                    </div>
                    <div id="revenue-chart"></div>
                </div>
            </div>
            <div class="col-md-7 d-flex flex-column">
                <div class="card h-100 flex-grow-1">
                    <div class="card-header">
                        <h2 class="card-title">Recent Bookings</h2>
                        <div class="dropdown">
                            <button class="card-more-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More options">
                                <i class="bi bi-three-dots"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-custom">
                                <li><a class="dropdown-item" href="{{ route('admin.reservations.index') }}"><i class="bi bi-calendar-check"></i> All bookings</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.reservations.index', ['status' => 'pending']) }}"><i class="bi bi-funnel"></i> Pending only</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="transaction-list">
                        @forelse($recent as $r)
                            <a href="{{ route('admin.reservations.show', $r) }}" class="transaction-item text-decoration-none">
                                <div class="transaction-icon" style="background:rgba(212,175,55,.15);color:#d4af37">
                                    <i class="bi {{ $r->isGroup() ? 'bi-people' : 'bi-table' }}"></i>
                                </div>
                                <div class="transaction-info">
                                    <div class="transaction-name">{{ $r->reservation_code }} · {{ $r->customer_name }}</div>
                                    <div class="transaction-date">{{ $r->start_at->format('M j, Y · h:i A') }} · {{ $r->guest_count }} guests · {{ ucfirst($r->reservation_status) }}</div>
                                </div>
                                <div class="transaction-amount">RM {{ number_format($r->total_amount, 2) }}</div>
                            </a>
                        @empty
                            <p class="text-muted-green mb-0">No bookings in this period yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
            <div class="col-md-5 d-flex flex-column">
                <div class="card h-100 flex-grow-1">
                    <div class="card-header">
                        <h2 class="card-title">Booking Mix</h2>
                        <div class="dropdown">
                            <button class="card-more-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More options">
                                <i class="bi bi-three-dots"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-custom">
                                <li><a class="dropdown-item" href="{{ route('admin.reservations.index') }}"><i class="bi bi-calendar-check"></i> All bookings</a></li>
                            </ul>
                        </div>
                    </div>
                    @php
                        $mixTotal = max(1, ($statusMix['pending'] ?? 0) + ($statusMix['confirmed'] ?? 0) + ($statusMix['completed'] ?? 0) + ($statusMix['cancelled'] ?? 0));
                        $mixRows = [
                            ['Pending', $statusMix['pending'] ?? 0, '#d4af37'],
                            ['Confirmed', $statusMix['confirmed'] ?? 0, '#7dd3fc'],
                            ['Completed', $statusMix['completed'] ?? 0, '#34d399'],
                            ['Cancelled', $statusMix['cancelled'] ?? 0, '#b0574f'],
                        ];
                    @endphp
                    @foreach($mixRows as [$label, $count, $color])
                        <div class="progress-container">
                            <div class="progress-label-row">
                                <span class="progress-label">{{ $label }}</span>
                                <span class="progress-value">{{ $count }}</span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="{{ $label }} bookings: {{ $count }}" aria-valuenow="{{ round($count / $mixTotal * 100) }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width:{{ round($count / $mixTotal * 100) }}%;background-color:{{ $color }}"></div>
                            </div>
                        </div>
                    @endforeach
                    <p class="chart-legend-label mt-2 mb-0">Shares within the selected period.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-4">
        <div class="right-panel-wrapper d-flex flex-column gap-4 h-100">
            <div class="card flex-grow-1 d-flex flex-column justify-content-between mb-0">
                <div class="card-header mb-1">
                    <h2 class="card-title">Booking Share</h2>
                </div>
                <div id="views-chart"></div>
                <div class="chart-legends-container">
                    <div class="chart-legend-item"><span class="legend-dot dot-gold"></span><span class="chart-legend-label">Pending</span></div>
                    <div class="chart-legend-item"><span class="legend-dot" style="background-color:#7dd3fc"></span><span class="chart-legend-label">Confirmed</span></div>
                    <div class="chart-legend-item"><span class="legend-dot" style="background-color:#34d399"></span><span class="chart-legend-label">Completed</span></div>
                </div>
            </div>
            <div class="promo-banner-card">
                <svg class="promo-banner-bg-shape" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <g transform="translate(50,50)">
                        <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6" fill="#D4AF37" />
                        <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6" fill="#D4AF37" transform="rotate(60)" />
                        <rect x="-6" y="-45" width="12" height="90" rx="6" ry="6" fill="#D4AF37" transform="rotate(120)" />
                    </g>
                </svg>
                <h3 class="promo-title">{{ $pendingCount }} bookings await your review.</h3>
                <p class="promo-desc">Confirm tables, verify payments and keep the floor moving.</p>
                <a class="btn-promo" href="{{ route('admin.reservations.index', ['status' => 'pending']) }}">Review pending now</a>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">
        <h2 class="card-title">Global Totals <span class="chart-legend-label">· all time, not date-filtered</span></h2>
    </div>
    <div class="row g-3">
        <div class="col-6 col-md-3"><div class="stat-label">Today’s visits</div><div class="stat-value-amount">{{ $todayCount }}</div></div>
        <div class="col-6 col-md-3"><div class="stat-label">Pending</div><div class="stat-value-amount">{{ $pendingCount }}</div></div>
        <div class="col-6 col-md-3"><div class="stat-label">Confirmed</div><div class="stat-value-amount">{{ $confirmedCount }}</div></div>
        <div class="col-6 col-md-3"><div class="stat-label">Completed</div><div class="stat-value-amount">{{ $completedCount }}</div></div>
    </div>
    <h3 class="card-title mt-4 mb-2" style="font-size:1rem">Upcoming visits</h3>
    <div class="transaction-list">
        @forelse($upcoming as $r)
            <a href="{{ route('admin.reservations.show', $r) }}" class="transaction-item text-decoration-none">
                <div class="transaction-icon" style="background:rgba(212,175,55,.15);color:#d4af37">
                    <i class="bi bi-calendar-event"></i>
                </div>
                <div class="transaction-info">
                    <div class="transaction-name">{{ $r->reservation_code }} · {{ $r->customer_name }}</div>
                    <div class="transaction-date">{{ $r->start_at->format('M j, Y · h:i A') }} · {{ $r->guest_count }} guests</div>
                </div>
                <div class="transaction-amount">RM {{ number_format($r->total_amount, 2) }}</div>
            </a>
        @empty
            <p class="text-muted-green mb-0">No upcoming visits scheduled.</p>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('spark/libs/apexcharts/apexcharts.min.js') }}"></script>
<script src="{{ asset('spark/libs/flatpickr/flatpickr.min.js') }}"></script>
@php
$chartData = [
    'labels' => array_column($series, 'label'),
    'bookings' => array_column($series, 'bookings'),
    'revenue' => array_column($series, 'revenue'),
    'statusMix' => [
        'pending' => (int) ($statusMix['pending'] ?? 0),
        'confirmed' => (int) ($statusMix['confirmed'] ?? 0),
        'completed' => (int) ($statusMix['completed'] ?? 0),
        'cancelled' => (int) ($statusMix['cancelled'] ?? 0),
    ],
    'from' => $range['from'],
    'to' => $range['to'],
];
@endphp
<script>
window.DrestoDashboard = @json($chartData);
</script>
<script src="{{ asset('spark/js/dresto-dashboard.js') }}"></script>
@endpush
