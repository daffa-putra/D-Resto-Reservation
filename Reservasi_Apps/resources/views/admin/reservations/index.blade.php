@extends('layouts.admin')

@section('title', 'Reservations · D’RESTO Admin')
@section('crumb', 'Reservations')

@section('content')
<div class="flex items-center justify-between gap-3 flex-wrap">
    <div>
        <h1 class="font-display text-3xl text-cream">Reservations</h1>
        <p class="text-muted text-sm mt-1">Flow: pending → confirmed → completed. Group bookings need a confirmed seating arrangement first.</p>
    </div>
</div>

<form method="GET" action="{{ route('admin.reservations.index') }}" class="card-lux p-4 mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 text-sm">
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Code, name or phone" class="input-lux sm:col-span-2 lg:col-span-2" aria-label="Search reservations">
    <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="input-lux" aria-label="Filter by date">
    <select name="status" class="input-lux" aria-label="Filter by status">
        <option value="">All statuses</option>
        @foreach(['pending', 'confirmed', 'completed', 'cancelled'] as $s)
            <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ ucfirst($s) }}</option>
        @endforeach
    </select>
    <select name="payment" class="input-lux" aria-label="Filter by payment">
        <option value="">All payments</option>
        @foreach(['unpaid' => 'Unpaid', 'pending_verification' => 'Pending verification', 'paid' => 'Paid'] as $v => $label)
            <option value="{{ $v }}" @selected(($filters['payment'] ?? '') === $v)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="booking_type" class="input-lux" aria-label="Filter by booking type">
        <option value="">Standard + Group</option>
        <option value="standard" @selected(($filters['booking_type'] ?? '') === 'standard')>Standard</option>
        <option value="group" @selected(($filters['booking_type'] ?? '') === 'group')>Group</option>
    </select>
    <select name="arrangement" class="input-lux" aria-label="Filter by arrangement">
        <option value="">All arrangements</option>
        @foreach(['pending_review' => 'Pending arrangement', 'quotation_pending' => 'Quotation pending', 'arrangement_proposed' => 'Arrangement proposed', 'confirmed' => 'Group confirmed', 'rejected' => 'Rejected'] as $v => $label)
            <option value="{{ $v }}" @selected(($filters['arrangement'] ?? '') === $v)>{{ $label }}</option>
        @endforeach
    </select>
    <div class="sm:col-span-2 lg:col-span-3 flex flex-col sm:flex-row gap-2">
        <button class="btn-gold btn-compact" type="submit">Apply Filters</button>
        <a href="{{ route('admin.reservations.index') }}" class="btn-outline-gold btn-compact text-center">Clear All</a>
    </div>
</form>

@php
$activeChips = [];
foreach (['q' => 'Search', 'date' => 'Date', 'status' => 'Status', 'payment' => 'Payment', 'booking_type' => 'Type', 'arrangement' => 'Arrangement'] as $k => $label) {
    if (!empty($filters[$k])) $activeChips[$k] = $label.': '.$filters[$k];
}
@endphp
@if(!empty($activeChips))
    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs" aria-label="Active filters">
        <span class="text-muted">{{ $reservations->total() }} result{{ $reservations->total() == 1 ? '' : 's' }}</span>
        @foreach($activeChips as $k => $chip)
            <a href="{{ route('admin.reservations.index', collect(request()->query())->except($k)->all()) }}" class="inline-flex items-center gap-1.5 min-h-[32px] px-2.5 rounded-full border border-gold/40 text-gold-light hover:bg-gold/10 transition" title="Remove this filter">{{ $chip }} <span aria-hidden="true">✕</span></a>
        @endforeach
    </div>
@endif

<div class="card-lux mt-4 overflow-x-auto" x-data="{ confirmOpen: false, confirmTitle: '', confirmMessage: '', confirmLabel: 'Confirm', confirmAction: '', confirmMethod: 'PATCH', confirmExtra: null }">
    @if($reservations->isEmpty())
        <div class="p-4"><x-empty-state title="No reservations found" hint="Try different search terms or clear the filters." /></div>
    @else
        {{-- Mobile: stacked cards (no horizontal scroll) --}}
        <div class="sm:hidden divide-y divide-gold/10">
            @foreach($reservations as $r)
                <article class="p-4 space-y-2" aria-label="Booking {{ $r->reservation_code }}">
                    <div class="flex items-center justify-between gap-2">
                        <a href="{{ route('admin.reservations.show', $r) }}" class="font-mono text-gold">{{ $r->reservation_code }}</a>
                        <x-status-badge tone="{{ $r->reservation_status }}">{{ ucfirst($r->reservation_status) }}</x-status-badge>
                    </div>
                    <p class="text-sm text-cream">{{ $r->customer_name }} <span class="text-muted">· {{ $r->customer_phone }}</span></p>
                    <p class="text-sm text-cream/90 tabular-nums">{{ $r->start_at->format('d M H:i') }} · {{ $r->guest_count }} guests ·
                        @if($r->isGroup()) Group ({{ $r->preferredArea->name ?? 'area TBC' }})
                        @else Table {{ $r->table->table_number ?? '—' }}
                        @endif
                    </p>
                    <p class="text-sm"><span class="text-gold-light font-semibold tabular-nums">RM {{ number_format($r->total_amount, 2) }}</span> <span class="text-muted">·</span> <x-status-badge tone="{{ $r->payment_status }}">{{ ucwords(str_replace('_', ' ', $r->payment_status)) }}</x-status-badge></p>
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        <a href="{{ route('admin.reservations.show', $r) }}" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-cream/20 text-xs text-cream/85">View</a>
                        @if(!$r->isGroup() && $r->reservation_status === 'pending')
                            <button type="button" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-gold/50 bg-gold/10 text-xs text-gold-light font-medium"
                                @click="confirmTitle = 'Confirm booking {{ $r->reservation_code }}?'; confirmMessage = 'This confirms the table, date and totals for {{ $r->customer_name }}.'; confirmLabel = 'Confirm Booking'; confirmAction = '{{ route('admin.reservations.status', $r) }}'; confirmMethod = 'PATCH'; confirmExtra = { name: 'to', value: 'confirmed' }; confirmOpen = true">Confirm</button>
                        @elseif($r->reservation_status === 'confirmed')
                            <button type="button" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-gold/50 bg-gold/10 text-xs text-gold-light font-medium"
                                @click="confirmTitle = 'Mark {{ $r->reservation_code }} completed?'; confirmMessage = 'The visit is finished and this record will close.'; confirmLabel = 'Mark Completed'; confirmAction = '{{ route('admin.reservations.status', $r) }}'; confirmMethod = 'PATCH'; confirmExtra = { name: 'to', value: 'completed' }; confirmOpen = true">Complete</button>
                        @elseif($r->isGroup() && $r->reservation_status === 'pending')
                            <a href="{{ route('admin.reservations.show', $r) }}" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-gold/50 text-xs text-gold-light">Arrange Seats</a>
                        @endif
                        @if(in_array($r->reservation_status, ['pending', 'confirmed'], true))
                            <button type="button" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-red-400/40 text-xs text-red-300"
                                @click="confirmTitle = 'Cancel booking {{ $r->reservation_code }}?'; confirmMessage = 'The table is released and the customer record is kept for audit.'; confirmLabel = 'Cancel Booking'; confirmAction = '{{ route('admin.reservations.status', $r) }}'; confirmMethod = 'PATCH'; confirmExtra = { name: 'to', value: 'cancelled' }; confirmOpen = true">Cancel</button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        <table class="table-lux min-w-[880px] hidden sm:table" aria-label="Reservations with status, payment and quick actions">
            <thead><tr>
                <th scope="col">Code</th><th scope="col">Customer</th><th scope="col">Visit</th><th scope="col">Table / Group</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col">Payment</th><th scope="col">Actions</th>
            </tr></thead>
            <tbody>
                @foreach($reservations as $r)
                    <tr>
                        <td><a href="{{ route('admin.reservations.show', $r) }}" class="font-mono text-gold hover:underline">{{ $r->reservation_code }}</a></td>
                        <td class="text-cream">{{ $r->customer_name }}<br><span class="text-muted text-xs">{{ $r->customer_phone }}</span></td>
                        <td class="text-cream/90 whitespace-nowrap">{{ $r->start_at->format('d M H:i') }}<br><span class="text-muted text-xs">{{ $r->guest_count }} guests</span></td>
                        <td class="text-cream/90">
                            @if($r->isGroup())
                                <x-status-badge tone="pending">Group · {{ $r->guest_count }}</x-status-badge><br>
                                <span class="text-muted text-xs">{{ $r->preferredArea->name ?? '' }} · {{ ucwords(str_replace('_', ' ', $r->arrangement_status ?? '')) }}</span>
                            @else
                                <span class="font-mono">{{ $r->table->table_number ?? '—' }}</span> <span class="text-muted text-xs">{{ $r->table->area->name ?? '' }}</span>
                            @endif
                        </td>
                        <td class="text-gold-light whitespace-nowrap tabular-nums">RM {{ number_format($r->total_amount, 2) }}</td>
                        <td><x-status-badge tone="{{ $r->reservation_status }}">{{ ucfirst($r->reservation_status) }}</x-status-badge></td>
                        <td><x-status-badge tone="{{ $r->payment_status }}">{{ ucwords(str_replace('_', ' ', $r->payment_status)) }}</x-status-badge></td>
                        <td class="whitespace-nowrap">
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('admin.reservations.show', $r) }}" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-cream/20 text-xs text-cream/85 hover:border-gold/50 hover:text-gold transition">View</a>
                                @if(!$r->isGroup() && $r->reservation_status === 'pending')
                                    <button type="button" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-gold/50 bg-gold/10 text-xs text-gold-light hover:bg-gold/20 transition font-medium"
                                        @click="confirmTitle = 'Confirm booking {{ $r->reservation_code }}?'; confirmMessage = 'This confirms the table, date and totals for {{ $r->customer_name }}.'; confirmLabel = 'Confirm Booking'; confirmAction = '{{ route('admin.reservations.status', $r) }}'; confirmMethod = 'PATCH'; confirmExtra = { name: 'to', value: 'confirmed' }; confirmOpen = true">Confirm</button>
                                @elseif($r->reservation_status === 'confirmed')
                                    <button type="button" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-gold/50 bg-gold/10 text-xs text-gold-light hover:bg-gold/20 transition font-medium"
                                        @click="confirmTitle = 'Mark {{ $r->reservation_code }} completed?'; confirmMessage = 'The visit is finished and this record will close.'; confirmLabel = 'Mark Completed'; confirmAction = '{{ route('admin.reservations.status', $r) }}'; confirmMethod = 'PATCH'; confirmExtra = { name: 'to', value: 'completed' }; confirmOpen = true">Complete</button>
                                @elseif($r->isGroup() && $r->reservation_status === 'pending')
                                    <a href="{{ route('admin.reservations.show', $r) }}" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-gold/50 text-xs text-gold-light hover:bg-gold/10 transition">Arrange Seats</a>
                                @endif
                                @if(in_array($r->reservation_status, ['pending', 'confirmed'], true))
                                    <button type="button" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-red-400/40 text-xs text-red-300 hover:bg-red-400/10 transition"
                                        @click="confirmTitle = 'Cancel booking {{ $r->reservation_code }}?'; confirmMessage = 'The table is released and the customer record is kept for audit.'; confirmLabel = 'Cancel Booking'; confirmAction = '{{ route('admin.reservations.status', $r) }}'; confirmMethod = 'PATCH'; confirmExtra = { name: 'to', value: 'cancelled' }; confirmOpen = true">Cancel</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $reservations->links() }}</div>
    @endif
    @include('admin._confirm-dialog')
</div>
@endsection
