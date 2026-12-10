@extends('layouts.admin')

@section('title', 'Tables · D’RESTO Admin')
@section('crumb', 'Tables')

@section('content')
<div x-data="{ confirmOpen: false, confirmTitle: '', confirmMessage: '', confirmLabel: 'Delete', confirmAction: '', confirmMethod: 'DELETE', confirmExtra: null }">
<div class="flex items-center justify-between gap-3 flex-wrap">
    <div>
        <h1 class="font-display text-3xl text-cream">Tables</h1>
        <p class="text-muted text-sm mt-1">Availability derives from bookings — “reserved” is never stored. Unsafe changes are blocked with an explanation.</p>
    </div>
    <a href="{{ route('admin.tables.create') }}" class="btn-gold btn-compact">+ New Table</a>
</div>

<div class="card-lux mt-4 overflow-x-auto">
    @if($tables->isEmpty())
        <div class="p-4"><x-empty-state title="No tables yet" hint="Create the first table, then position it in the floor plan editor." /></div>
    @else
        <table class="table-lux min-w-[760px]" aria-label="Restaurant tables with area, seats and status">
            <thead><tr>
                <th scope="col">Number</th><th scope="col">Area</th><th scope="col">Seats</th><th scope="col">Status</th><th scope="col">Active</th><th scope="col">Bookings</th><th scope="col">Actions</th>
            </tr></thead>
            <tbody>
                @foreach($tables as $t)
                    <tr>
                        <td><a href="{{ route('admin.tables.show', $t) }}" class="font-mono text-gold hover:underline">{{ $t->table_number }}</a></td>
                        <td class="text-muted">{{ $t->area->name ?? '—' }}</td>
                        <td class="text-cream tabular-nums">{{ $t->capacity }}</td>
                        <td>@if($t->operational_status === 'maintenance')<x-status-badge tone="neutral">Maintenance</x-status-badge>@else<x-status-badge tone="completed">Available</x-status-badge>@endif</td>
                        <td>@if($t->is_active)<x-status-badge tone="pending">Yes</x-status-badge>@else<x-status-badge tone="neutral">No</x-status-badge>@endif</td>
                        <td class="text-muted tabular-nums">{{ $t->reservations_count }}</td>
                        <td class="text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.tables.show', $t) }}" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-cream/20 text-xs text-cream/85 hover:border-gold/50 hover:text-gold transition">View</a>
                                <a href="{{ route('admin.tables.edit', $t) }}" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-cream/20 text-xs text-cream/85 hover:border-gold/50 hover:text-gold transition">Edit</a>
                                <button type="button" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-red-400/40 text-xs text-red-300 hover:bg-red-400/10 transition"
                                    @click="confirmTitle = 'Delete table {{ $t->table_number }}?'; confirmMessage = 'Only possible when the table has zero booking history. This cannot be undone.'; confirmLabel = 'Delete Table'; confirmAction = '{{ route('admin.tables.destroy', $t) }}'; confirmMethod = 'DELETE'; confirmExtra = null; confirmOpen = true">Delete</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $tables->links() }}</div>
    @endif
</div>
@include('admin._confirm-dialog')
</div>
@endsection
