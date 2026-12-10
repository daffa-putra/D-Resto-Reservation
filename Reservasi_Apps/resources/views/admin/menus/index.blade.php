@extends('layouts.admin')

@section('title', 'Menus · D’RESTO Admin')
@section('crumb', 'Menus')

@section('content')
<div x-data="{ confirmOpen: false, confirmTitle: '', confirmMessage: '', confirmLabel: 'Delete', confirmAction: '', confirmMethod: 'DELETE', confirmExtra: null }">
<div class="flex items-center justify-between gap-3 flex-wrap">
    <div>
        <h1 class="font-display text-3xl text-cream">Menus</h1>
        <p class="text-muted text-sm mt-1">Dishes served from this list. Price changes never rewrite past booking snapshots.</p>
    </div>
    <a href="{{ route('admin.menus.create') }}" class="btn-gold btn-compact">+ New Dish</a>
</div>

<form method="GET" action="{{ route('admin.menus.index') }}" class="card-lux p-4 mt-4 flex flex-col sm:flex-row gap-2 text-sm">
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search dishes" class="input-lux sm:max-w-xs" aria-label="Search dishes">
    <select name="category" class="input-lux sm:max-w-xs" aria-label="Filter by category">
        <option value="">All categories</option>
        @foreach($categories as $c)
            <option value="{{ $c->id }}" @selected(($filters['category'] ?? '') == $c->id)>{{ $c->name }}</option>
        @endforeach
    </select>
    <div class="flex flex-col sm:flex-row gap-2">
        <button class="btn-gold btn-compact sm:w-auto w-full" type="submit">Filter</button>
        <a href="{{ route('admin.menus.index') }}" class="btn-outline-gold btn-compact sm:w-auto w-full text-center">Clear</a>
    </div>
</form>

<div class="card-lux mt-4 overflow-x-auto">
    @if($menus->isEmpty())
        <div class="p-4"><x-empty-state title="No dishes found" hint="Adjust the filters or create a new dish." /></div>
    @else
        <table class="table-lux min-w-[760px]" aria-label="Dishes with category, price and availability">
            <thead><tr>
                <th scope="col">Dish</th><th scope="col">Category</th><th scope="col">Price</th><th scope="col">Available</th><th scope="col">Active</th><th scope="col">Actions</th>
            </tr></thead>
            <tbody>
                @foreach($menus as $m)
                    <tr>
                        <td>
                            <span class="flex items-center gap-2.5">
                                <span class="w-10 h-10 rounded-lg overflow-hidden bg-coal border border-gold/15 shrink-0" aria-hidden="true">
                                    @if($m->photo_path && file_exists(public_path('storage/'.$m->photo_path)))
                                        <img src="{{ asset('storage/'.$m->photo_path) }}" alt="" width="80" height="80" class="w-full h-full object-cover" loading="lazy">
                                    @else
                                        <span class="w-full h-full flex items-center justify-center text-gold/80 font-display text-lg">{{ strtoupper(mb_substr($m->name, 0, 1)) }}</span>
                                    @endif
                                </span>
                                <span class="text-cream">{{ $m->name }}</span>
                            </span>
                        </td>
                        <td class="text-muted">{{ $m->category->name ?? '—' }}</td>
                        <td class="text-gold-light whitespace-nowrap tabular-nums">RM {{ number_format($m->price, 2) }}</td>
                        <td>@if($m->is_available)<x-status-badge tone="completed">Yes</x-status-badge>@else<x-status-badge tone="attention">No</x-status-badge>@endif</td>
                        <td>@if($m->is_active)<x-status-badge tone="pending">Yes</x-status-badge>@else<x-status-badge tone="neutral">No</x-status-badge>@endif</td>
                        <td class="text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.menus.edit', $m) }}" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-cream/20 text-xs text-cream/85 hover:border-gold/50 hover:text-gold transition">Edit</a>
                                <button type="button" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-red-400/40 text-xs text-red-300 hover:bg-red-400/10 transition"
                                    @click="confirmTitle = 'Delete dish {{ $m->name }}?'; confirmMessage = 'Blocked when past bookings reference it. This cannot be undone.'; confirmLabel = 'Delete Dish'; confirmAction = '{{ route('admin.menus.destroy', $m) }}'; confirmMethod = 'DELETE'; confirmExtra = null; confirmOpen = true">Delete</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $menus->links() }}</div>
    @endif
</div>
@include('admin._confirm-dialog')
</div>
@endsection
