@extends('layouts.admin')

@section('title', 'Table '.$table->table_number.' · D’RESTO Admin')
@section('crumb', 'Tables / '.$table->table_number)

@section('content')
<div class="flex items-center justify-between gap-3 flex-wrap">
    <h1 class="font-display text-3xl text-cream font-mono">{{ $table->table_number }}</h1>
    <div class="flex flex-col sm:flex-row gap-2">
        <a href="{{ route('admin.tables.index') }}" class="btn-outline-gold btn-compact text-center">← Tables</a>
        <a href="{{ route('admin.tables.edit', $table) }}" class="btn-gold btn-compact text-center">Edit Table</a>
    </div>
</div>

<div class="grid gap-4 lg:grid-cols-2 mt-4">
    <section class="card-lux p-5 text-sm" aria-labelledby="table-details-h">
        <h2 id="table-details-h" class="font-display text-lg text-cream">Details</h2>
        <dl class="mt-3 space-y-2">
            <div class="flex gap-3"><dt class="text-muted w-28 shrink-0">Area</dt><dd class="text-cream">{{ $table->area->name ?? '—' }}</dd></div>
            <div class="flex gap-3"><dt class="text-muted w-28 shrink-0">Capacity</dt><dd class="text-cream tabular-nums">{{ $table->capacity }} seats</dd></div>
            <div class="flex gap-3"><dt class="text-muted w-28 shrink-0">Shape</dt><dd class="text-cream">{{ ucfirst($table->shape) }}</dd></div>
            <div class="flex gap-3"><dt class="text-muted w-28 shrink-0">Position</dt><dd class="text-cream tabular-nums">({{ $table->x_pos }}, {{ $table->y_pos }})</dd></div>
            <div class="flex gap-3"><dt class="text-muted w-28 shrink-0">Status</dt><dd>@if($table->operational_status === 'maintenance')<x-status-badge tone="neutral">Maintenance</x-status-badge>@else<x-status-badge tone="completed">Available</x-status-badge>@endif</dd></div>
            <div class="flex gap-3"><dt class="text-muted w-28 shrink-0">Active</dt><dd>@if($table->is_active)<x-status-badge tone="pending">Yes</x-status-badge>@else<x-status-badge tone="neutral">No</x-status-badge>@endif</dd></div>
        </dl>
        <a href="{{ route('admin.floor-plan.edit') }}" class="btn-outline-gold btn-compact mt-4">Open in Floor Plan Editor</a>
    </section>
    <section class="card-lux p-5 text-sm" aria-labelledby="upcoming-h">
        <h2 id="upcoming-h" class="font-display text-lg text-cream">Upcoming bookings</h2>
        @if($upcoming->isEmpty())
            <div class="mt-3"><x-empty-state title="No upcoming bookings" hint="Safe to maintain, deactivate or resize this table." /></div>
        @else
            <ul class="mt-2 divide-y divide-gold/10">
                @foreach($upcoming as $r)
                    <li class="py-2.5 flex justify-between gap-3 min-h-[44px] items-center">
                        <a href="{{ route('admin.reservations.show', $r) }}" class="font-mono text-gold hover:underline shrink-0">{{ $r->reservation_code }}</a>
                        <span class="text-muted text-right tabular-nums">{{ $r->start_at->format('d M H:i') }} · {{ $r->guest_count }} guests · {{ ucfirst($r->reservation_status) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
