@extends('layouts.admin')

@section('title', 'Packages · D’RESTO Admin')
@section('crumb', 'Packages')

@section('content')
<div x-data="{ confirmOpen: false, confirmTitle: '', confirmMessage: '', confirmLabel: 'Delete', confirmAction: '', confirmMethod: 'DELETE', confirmExtra: null }">
<div class="flex items-center justify-between gap-3 flex-wrap">
    <div>
        <h1 class="font-display text-3xl text-cream">Packages</h1>
        <p class="text-muted text-sm mt-1">Celebration sets with guest ranges, pricing policies and optional add-ons.</p>
    </div>
    <a href="{{ route('admin.packages.create') }}" class="btn-gold btn-compact">+ New Package</a>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 mt-4">
    @forelse($packages as $p)
        <article class="card-lux overflow-hidden flex flex-col">
            @if($p->cover_path && file_exists(public_path('storage/'.$p->cover_path)))
                <img src="{{ asset('storage/'.$p->cover_path) }}" alt="{{ $p->name }} package cover" width="600" height="450" class="w-full aspect-[4/3] object-cover" loading="lazy">
            @else
                <span class="w-full aspect-[4/3] flex items-center justify-center bg-coal border-b border-gold/15 font-display text-4xl text-gold/80" aria-hidden="true">{{ strtoupper(mb_substr($p->name, 0, 1)) }}</span>
            @endif
            <div class="p-4 flex flex-col flex-1 text-sm">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="font-display text-lg text-cream leading-snug">{{ $p->name }}</h2>
                    @if($p->is_active)<x-status-badge tone="completed">Active</x-status-badge>@else<x-status-badge tone="neutral">Inactive</x-status-badge>@endif
                </div>
                <p class="text-gold font-semibold mt-1 tabular-nums">RM {{ number_format($p->price, 2) }} <span class="text-xs text-muted font-normal">· {{ $p->guest_range }}</span></p>
                <p class="text-muted text-xs mt-1 tabular-nums">{{ $p->addons_count }} add-on(s) · {{ $p->reservations_count }} booking(s)</p>
                <div class="flex-1 min-h-3"></div>
                <div class="flex gap-2 pt-3 border-t border-gold/15">
                    <a href="{{ route('admin.packages.edit', $p) }}" class="btn-outline-gold btn-compact flex-1 text-center">Edit + Add-ons</a>
                    <button type="button" class="btn-danger btn-compact" aria-label="Delete package {{ $p->name }}"
                        @click="confirmTitle = 'Delete package {{ $p->name }}?'; confirmMessage = 'Blocked when bookings reference it. This cannot be undone.'; confirmLabel = 'Delete Package'; confirmAction = '{{ route('admin.packages.destroy', $p) }}'; confirmMethod = 'DELETE'; confirmExtra = null; confirmOpen = true">Delete</button>
                </div>
            </div>
        </article>
    @empty
        <div class="sm:col-span-2 xl:col-span-3"><x-empty-state title="No packages" hint="Create the first dining package to offer celebration sets." /></div>
    @endforelse
</div>
<div class="mt-4 max-w-md">{{ $packages->links() }}</div>
@include('admin._confirm-dialog')
</div>
@endsection
