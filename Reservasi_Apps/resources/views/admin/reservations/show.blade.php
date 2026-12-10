@extends('layouts.admin')

@section('title', $reservation->reservation_code.' · D’RESTO Admin')
@section('crumb', 'Reservations / '.$reservation->reservation_code)

@section('content')
<div x-data="{ confirmOpen: false, confirmTitle: '', confirmMessage: '', confirmLabel: 'Confirm', confirmAction: '', confirmMethod: 'PATCH', confirmExtra: null }">
<div class="flex items-center justify-between gap-3 flex-wrap">
    <div class="flex items-center gap-3 min-w-0">
        <h1 class="font-display text-3xl text-gold font-mono truncate">{{ $reservation->reservation_code }}</h1>
        <x-status-badge tone="{{ $reservation->reservation_status }}">{{ ucfirst($reservation->reservation_status) }}</x-status-badge>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('admin.reservations.index') }}" class="btn-outline-gold btn-compact">← List</a>
        @if(in_array($reservation->reservation_status, ['pending', 'confirmed'], true) && !$reservation->isGroup())
            <a href="{{ route('admin.reservations.edit', $reservation) }}" class="btn-gold btn-compact">Edit Booking</a>
        @endif
    </div>
</div>

<div class="grid gap-4 lg:grid-cols-3 mt-4">
    <section class="card-lux p-5 lg:col-span-2 text-sm space-y-5" aria-labelledby="booking-h">
        <div>
            <h2 id="booking-h" class="font-display text-lg text-cream">Customer</h2>
            <p class="text-cream mt-1">{{ $reservation->customer_name }} · {{ $reservation->customer_phone }}</p>
            @if($reservation->customer_email)<p class="text-muted">{{ $reservation->customer_email }}</p>@endif
            @if($reservation->special_request)<p class="text-muted mt-1">“{{ $reservation->special_request }}”</p>@endif
        </div>
        <div class="pt-4 border-t border-gold/15">
            <h2 class="font-display text-lg text-cream">Visit</h2>
            <p class="text-cream mt-1 tabular-nums">{{ $reservation->start_at->format('D, d M Y · H:i') }}–{{ $reservation->end_at->format('H:i') }} · {{ $reservation->guest_count }} guests</p>
            @if($reservation->isGroup())
                <p class="text-muted mt-1">Preferred area: {{ $reservation->preferredArea->name ?? '—' }} · <x-status-badge tone="{{ $reservation->arrangement_status === 'confirmed' ? 'completed' : 'pending' }}">{{ ucwords(str_replace('_', ' ', $reservation->arrangement_status)) }}</x-status-badge></p>
                @if($reservation->occasion)<p class="text-muted mt-1">Occasion: {{ $reservation->occasion }}</p>@endif
                @if($reservation->seating_notes)<p class="text-muted mt-1">“{{ $reservation->seating_notes }}”</p>@endif
                @if($reservation->allocatedTables->isNotEmpty())
                    <p class="text-muted mt-1">Allocated ({{ $allocatedSeats ?? $reservation->allocatedTables->sum('capacity') }} seats): {{ $reservation->allocatedTables->pluck('table_number')->join(', ') }}</p>
                @endif
                @if($reservation->admin_notes)<p class="text-gold-light text-xs mt-1.5">Staff note: {{ $reservation->admin_notes }}</p>@endif
            @else
                <p class="text-muted mt-1">Table <span class="font-mono text-cream">{{ $reservation->table->table_number ?? '—' }}</span> · {{ $reservation->table->area->name ?? '' }}</p>
            @endif
        </div>
        <div class="pt-4 border-t border-gold/15">
            <h2 class="font-display text-lg text-cream">Order <span class="text-xs text-muted font-sans font-normal">(snapshots — frozen at booking)</span></h2>
            @if($reservation->package)
                <dl class="mt-2 space-y-1.5">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Package: <span class="text-cream">{{ $reservation->package_snapshot['name'] ?? $reservation->package->name }}</span></dt><dd class="text-cream tabular-nums">RM {{ number_format($reservation->package_snapshot['price'] ?? $reservation->package->price, 2) }}</dd></div>
                    @if($reservation->isGroup() && isset($reservation->package_snapshot['additional_guests']))
                        <div class="flex justify-between gap-3"><dt class="text-muted">Included: {{ $reservation->package_snapshot['included_guests'] ?? '—' }} · Extra: {{ $reservation->package_snapshot['additional_guests'] }}@if(!empty($reservation->package_snapshot['surcharge_label'])) · {{ $reservation->package_snapshot['surcharge_label'] }}@endif</dt><dd class="text-cream tabular-nums">@if(!empty($reservation->package_snapshot['surcharge']))RM {{ number_format($reservation->package_snapshot['surcharge'], 2) }}@else — @endif</dd></div>
                    @endif
                    @foreach($reservation->package_snapshot['addons'] ?? [] as $addon)
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ $addon['name'] }} (add-on)</dt><dd class="text-cream tabular-nums">RM {{ number_format($addon['price'], 2) }}</dd></div>
                    @endforeach
                </dl>
            @endif
            @if($reservation->items->isNotEmpty())
                <dl class="mt-1.5 space-y-1.5">
                    @foreach($reservation->items as $item)
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ $item->menu_name_snapshot }} × {{ $item->quantity }}</dt><dd class="text-cream tabular-nums">RM {{ number_format($item->subtotal, 2) }}</dd></div>
                    @endforeach
                </dl>
            @elseif(!$reservation->package)
                <p class="text-muted mt-2">Table-only reservation.</p>
            @endif
            <div class="flex justify-between items-baseline gap-3 mt-3 pt-3 border-t border-gold/15">
                <span class="text-cream font-medium">Total</span>
                <span class="text-right"><span class="text-gold font-display text-xl tabular-nums">RM {{ number_format($reservation->total_amount, 2) }}</span>
                @if($reservation->is_estimate)<br><span class="mt-1 inline-block"><x-status-badge tone="estimate">Estimate — quotation pending</x-status-badge></span>@endif</span>
            </div>
            @if($reservation->quoted_total !== null)<p class="text-muted text-xs mt-1 text-right tabular-nums">Admin quote: RM {{ number_format($reservation->quoted_total, 2) }}</p>@endif
        </div>
        <div class="pt-4 border-t border-gold/15 text-xs text-muted flex flex-wrap gap-x-4 gap-y-1">
            <span>Status: <x-status-badge tone="{{ $reservation->reservation_status }}">{{ ucfirst($reservation->reservation_status) }}</x-status-badge></span>
            <span>Payment: <x-status-badge tone="{{ $reservation->payment_status }}">{{ ucwords(str_replace('_', ' ', $reservation->payment_status)) }}</x-status-badge></span>
            @if($reservation->paid_at)<span>Paid {{ $reservation->paid_at->format('d M Y H:i') }}</span>@endif
            @if($reservation->payment_reference)<span>Ref: {{ $reservation->payment_reference }}</span>@endif
        </div>
    </section>

    <div class="space-y-4">
        <section class="card-lux p-5 text-sm" aria-labelledby="status-h">
            <h2 id="status-h" class="font-display text-lg text-cream">Status</h2>
            @if(empty($transitions))
                <p class="text-muted mt-2">Terminal state ({{ $reservation->reservation_status }}). No further transitions.</p>
            @else
                <div class="mt-3 space-y-2">
                    @foreach($transitions as $to)
                        <button type="button" @class(['btn-outline-gold btn-compact w-full', 'btn-danger btn-compact w-full' => $to === 'cancelled'])
                            @click="confirmTitle = 'Move {{ $reservation->reservation_code }} to {{ $to }}?'; confirmMessage = '{{ $to === 'cancelled' ? 'The table is released and the record is kept for audit.' : 'The customer record updates immediately.' }}'; confirmLabel = 'Mark {{ ucfirst($to) }}'; confirmAction = '{{ route('admin.reservations.status', $reservation) }}'; confirmMethod = 'PATCH'; confirmExtra = { name: 'to', value: '{{ $to }}' }; confirmOpen = true">Mark {{ ucfirst($to) }}</button>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card-lux p-5 text-sm" aria-labelledby="payment-h" x-data="{ saving: false }">
            <h2 id="payment-h" class="font-display text-lg text-cream">Payment</h2>
            @if($reservation->reservation_status === 'cancelled')
                <p class="text-muted mt-2">Frozen — cancelled reservations cannot change payment.</p>
            @else
                <form method="POST" action="{{ route('admin.reservations.payment', $reservation) }}" class="mt-3 space-y-3" @submit="saving = true">
                    @csrf @method('PATCH')
                    <p class="text-xs text-muted">Total due: <span class="text-gold font-semibold tabular-nums">RM {{ number_format($reservation->total_amount, 2) }}</span></p>
                    <div>
                        <label class="label-lux" for="payment_status">Status</label>
                        <select id="payment_status" name="payment_status" class="input-lux">
                            @foreach($paymentStatuses as $s)
                                <option value="{{ $s }}" @selected($reservation->payment_status === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label-lux" for="payment_method">Method</label>
                        <select id="payment_method" name="payment_method" class="input-lux">
                            <option value="">— keep current —</option>
                            @foreach($paymentMethods as $m)
                                <option value="{{ $m }}" @selected($reservation->payment_method === $m)>{{ ucwords(str_replace('_', ' ', $m)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label-lux" for="payment_reference">Reference <span class="text-muted font-normal">(optional)</span></label>
                        <input id="payment_reference" name="payment_reference" type="text" class="input-lux" maxlength="100" value="{{ old('payment_reference', $reservation->payment_reference) }}" placeholder="Receipt / transfer ref">
                    </div>
                    <button class="btn-gold btn-compact w-full" :disabled="saving" x-text="saving ? 'Recording…' : 'Record Payment'">Record Payment</button>
                </form>
                <p class="field-hint">Only an explicit <em>paid</em> status stamps payment — changing the method alone never marks it received.</p>
            @endif
        </section>

        @if($reservation->isGroup())
            <section class="card-lux p-5 text-sm" aria-labelledby="seating-h"
                x-data="{ sel: {{ json_encode($allocatedIds) }}, caps: {{ json_encode($capacityMap) }}, q: '' }">
                <h2 id="seating-h" class="font-display text-lg text-cream">Seating arrangement</h2>
                <p class="text-muted mt-1">Needed: <span class="text-cream font-semibold tabular-nums">{{ $reservation->guest_count }} seats</span> · Allocated: <span class="text-gold font-semibold tabular-nums" x-text="sel.reduce((s, id) => s + (caps[id] || 0), 0) + ' seats'"></span></p>

                <form method="POST" action="{{ route('admin.reservations.allocation', $reservation) }}" class="mt-3 space-y-3">
                    @csrf
                    <input type="search" x-model="q" placeholder="Filter tables…" class="input-lux" aria-label="Filter tables">
                    <div class="max-h-64 overflow-y-auto border border-gold/15 rounded-lg p-2 space-y-1">
                        @foreach($candidates as $c)
                            <label class="flex items-center gap-2.5 text-xs min-h-[40px] px-1 rounded {{ $c['eligible'] ? 'text-cream' : 'text-muted' }}" x-show="'{{ strtolower($c['table']->table_number.' '.$c['table']->area->name) }}'.includes(q.toLowerCase())">
                                <input type="checkbox" name="tables[]" value="{{ $c['table']->id }}" x-model.number="sel" class="min-h-[18px] min-w-[18px] accent-gold"
                                    @disabled(!$c['eligible'] && !$reservation->allocatedTables->contains($c['table']->id))>
                                <span class="font-mono">{{ $c['table']->table_number }}</span>
                                <span class="truncate">{{ $c['table']->area->name ?? '' }} · {{ $c['table']->capacity }} seats</span>
                                @if(!$c['eligible'])<span class="text-red-300 shrink-0">({{ $c['reason'] }})</span>@endif
                            </label>
                        @endforeach
                    </div>
                    <div>
                        <label class="label-lux" for="alloc-notes">Staff note <span class="text-muted font-normal">(visible to team)</span></label>
                        <input id="alloc-notes" name="admin_notes" class="input-lux" maxlength="1000" value="{{ old('admin_notes', $reservation->admin_notes) }}">
                    </div>
                    <div>
                        <label class="label-lux" for="alloc-quote">Quoted total RM <span class="text-muted font-normal">(optional)</span></label>
                        <input id="alloc-quote" name="quoted_total" type="number" min="0" step="0.01" class="input-lux" value="{{ old('quoted_total', $reservation->quoted_total) }}">
                    </div>
                    <button class="btn-outline-gold btn-compact w-full">Propose Arrangement</button>
                </form>

                @if(!empty($arrangementTransitions))
                    <div class="mt-3 space-y-2 border-t border-gold/15 pt-3">
                        @foreach($arrangementTransitions as $to)
                            <button type="button" @class(['btn-gold btn-compact w-full', 'btn-danger btn-compact w-full' => $to === 'rejected'])
                                @click="confirmTitle = 'Move arrangement to {{ ucwords(str_replace('_', ' ', $to)) }}?'; confirmMessage = '{{ $to === 'confirmed' ? 'Seats must cover the whole party.' : ($to === 'rejected' ? 'The reservation will be cancelled and tables released.' : 'The group will be notified of the new state.') }}'; confirmLabel = '{{ ucwords(str_replace('_', ' ', $to)) }}'; confirmAction = '{{ route('admin.reservations.arrangement', $reservation) }}'; confirmMethod = 'PATCH'; confirmExtra = { name: 'to', value: '{{ $to }}' }; confirmOpen = true">{{ ucwords(str_replace('_', ' ', $to)) }}</button>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted text-xs mt-3">Arrangement decided ({{ ucwords(str_replace('_', ' ', $reservation->arrangement_status)) }}).</p>
                @endif
            </section>
        @endif
    </div>
</div>
@include('admin._confirm-dialog')
</div>
@endsection
