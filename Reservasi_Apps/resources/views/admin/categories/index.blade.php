@extends('layouts.admin')

@section('title', 'Menu Categories · D’RESTO Admin')
@section('crumb', 'Menu Categories')

@section('content')
<div x-data="{ confirmOpen: false, confirmTitle: '', confirmMessage: '', confirmLabel: 'Delete', confirmAction: '', confirmMethod: 'DELETE', confirmExtra: null }">
<div class="flex items-center justify-between gap-3 flex-wrap">
    <div>
        <h1 class="font-display text-3xl text-cream">Menu Categories</h1>
        <p class="text-muted text-sm mt-1">Groups dishes on the public menu and in the booking flow.</p>
    </div>
    <a href="{{ route('admin.categories.create') }}" class="btn-gold btn-compact">+ New Category</a>
</div>

<div class="card-lux mt-4 overflow-x-auto">
    @if($categories->isEmpty())
        <div class="p-4"><x-empty-state title="No categories" hint="Create the first menu category to organise dishes." /></div>
    @else
        <table class="table-lux min-w-[600px]" aria-label="Menu categories with dish counts">
            <thead><tr>
                <th scope="col">Order</th><th scope="col">Name</th><th scope="col">Dishes</th><th scope="col">Status</th><th scope="col">Actions</th>
            </tr></thead>
            <tbody>
                @foreach($categories as $c)
                    <tr>
                        <td class="text-muted tabular-nums">{{ $c->display_order }}</td>
                        <td class="text-cream">{{ $c->name }}<br><span class="text-muted text-xs">{{ $c->description ?: '—' }}</span></td>
                        <td class="text-cream tabular-nums">{{ $c->menus_count }}</td>
                        <td>@if($c->is_active)<x-status-badge tone="completed">Active</x-status-badge>@else<x-status-badge tone="neutral">Inactive</x-status-badge>@endif</td>
                        <td class="text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.categories.edit', $c) }}" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-cream/20 text-xs text-cream/85 hover:border-gold/50 hover:text-gold transition">Edit</a>
                                <button type="button" class="min-h-[36px] inline-flex items-center px-3 rounded-lg border border-red-400/40 text-xs text-red-300 hover:bg-red-400/10 transition"
                                    @click="confirmTitle = 'Delete category {{ $c->name }}?'; confirmMessage = 'Dishes in this category must be moved first.'; confirmLabel = 'Delete Category'; confirmAction = '{{ route('admin.categories.destroy', $c) }}'; confirmMethod = 'DELETE'; confirmExtra = null; confirmOpen = true">Delete</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $categories->links() }}</div>
    @endif
</div>
@include('admin._confirm-dialog')
</div>
@endsection
