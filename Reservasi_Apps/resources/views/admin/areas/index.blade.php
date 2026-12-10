@extends('layouts.admin')

@section('title', 'Areas · D’RESTO Admin')
@section('crumb', 'Areas')

@section('content')
<div x-data="{ confirmOpen: false, confirmTitle: '', confirmMessage: '', confirmLabel: 'Delete', confirmAction: '', confirmMethod: 'DELETE', confirmExtra: null }">
<div class="flex items-center justify-between gap-3 flex-wrap">
    <div>
        <h1 class="font-display text-3xl text-cream">Areas</h1>
        <p class="text-muted text-sm mt-1">Dining zones shown on the floor plan and group area picker.</p>
    </div>
    <div class="flex flex-col sm:flex-row gap-2">
        <a href="{{ route('admin.floor-plan.edit') }}" class="btn-outline-gold btn-compact text-center">Floor Plan Editor</a>
        <a href="{{ route('admin.areas.create') }}" class="btn-gold btn-compact text-center">+ New Area</a>
    </div>
</div>

<div class="card-lux mt-4 overflow-x-auto">
    @if($areas->isEmpty())
        <div class="p-4"><x-empty-state title="No areas yet" hint="Create the first dining zone to start the floor plan." /></div>
    @else
        <table class="table-lux min-w-[640px]" aria-label="Dining areas with table counts and status">
            <thead><tr>
                <th scope="col">Order</th><th scope="col">Name</th><th scope="col">Tables</th><th scope="col">Status</th><th scope="col">Actions</th>
            </tr></thead>
            <tbody>
                @foreach($areas as $a)
                    <tr>
                        <td class="text-muted tabular-nums">{{ $a->display_order }}</td>
                        <td class="text-cream">{{ $a->name }}<br><span class="text-muted text-xs">{{ $a->description ?: '—' }}</span></td>
                        <td class="text-muted tabular-nums whitespace-nowrap">{{ $a->tables_count }} total · {{ $a->active_tables_count }} active</td>
                        <td><x-status-badge tone="{{ $a->is_active ? 'completed' : 'neutral' }}">{{ $a->is_active ? 'Active' : 'Inactive' }}</x-status-badge></td>
                        <td class="text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.areas.edit', $a) }}" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-cream/20 text-xs text-cream/85 hover:border-gold/50 hover:text-gold transition">Edit</a>
                                <button type="button" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-red-400/40 text-xs text-red-300 hover:bg-red-400/10 transition"
                                    @click="confirmTitle = 'Delete area {{ $a->name }}?'; confirmMessage = 'Only possible when the area has no tables. This cannot be undone.'; confirmLabel = 'Delete Area'; confirmAction = '{{ route('admin.areas.destroy', $a) }}'; confirmMethod = 'DELETE'; confirmExtra = null; confirmOpen = true">Delete</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $areas->links() }}</div>
    @endif
</div>
@include('admin._confirm-dialog')
</div>
@endsection
