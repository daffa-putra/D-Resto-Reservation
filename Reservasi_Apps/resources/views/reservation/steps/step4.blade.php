@extends('layouts.public')

@section('title', 'Choose Your Table · Step 4 · D’RESTO')

@section('content')
@php
$maxX = max(640, $tables->max('x_pos') + 110);
$maxY = max(460, $tables->max('y_pos') + 130);
$zoneColors = ['Indoor' => '#D4AF37', 'Outdoor' => '#7dd3fc', 'VIP' => '#c084fc'];
$reasonLabel = ['reserved' => 'Reserved', 'maintenance' => 'Maintenance', 'capacity' => 'Too small', 'unavailable' => 'Unavailable'];
@endphp
<section class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 md:pt-14 pb-10" x-data="{ selected: {{ (int) old('table_id', $selected ?? 0) ?: 'null' }} }">
    <p class="eyebrow">Reservation</p>
    <h1 class="font-display text-3xl md:text-4xl text-cream mt-2">Choose your table</h1>
    @include('reservation._progress', ['current' => 4])

    <p class="text-sm text-muted mt-3">
        {{ \Carbon\Carbon::parse($draft['date'])->format('D, d M Y') }} ·
        {{ $start->format('H:i') }}–{{ $end->format('H:i') }} ·
        {{ $draft['guests'] }} {{ $draft['guests'] == 1 ? 'guest' : 'guests' }}
        <a href="{{ route('reservation.step', ['step' => 1]) }}" class="text-gold underline ml-1 underline-offset-2">Edit date &amp; guests</a>
    </p>

    @if($stale)
        <div class="mt-3"><x-alert tone="info">Your previously selected table just became unavailable — please pick another.</x-alert></div>
    @endif
    @error('table_id')
        <div class="mt-3"><x-alert tone="error">{{ $message }}</x-alert></div>
    @enderror

    <div class="grid gap-5 lg:grid-cols-3 mt-5">
        <div class="lg:col-span-2 card-lux p-3 sm:p-5">
            <svg viewBox="0 0 {{ $maxX }} {{ $maxY }}" class="table-map w-full h-auto select-none" role="group" aria-label="Restaurant floor plan. Tables with a gold outline are available, crossed tables are reserved, dashed tables are in maintenance.">
                @foreach($areas as $area)
                    @php
                    $inArea = $tables->where('area_id', $area->id);
                    if ($inArea->isEmpty()) continue;
                    $zx = $inArea->min('x_pos') - 78; $zy = $inArea->min('y_pos') - 88;
                    $zw = $inArea->max('x_pos') - $inArea->min('x_pos') + 156;
                    $zh = $inArea->max('y_pos') - $inArea->min('y_pos') + 166;
                    @endphp
                    <rect x="{{ $zx }}" y="{{ $zy }}" width="{{ $zw }}" height="{{ $zh }}" rx="14" fill="none" stroke="{{ $zoneColors[$area->name] ?? '#D4AF37' }}" stroke-opacity="0.35" stroke-dasharray="8 6" stroke-width="2" />
                    <text x="{{ $zx + 12 }}" y="{{ $zy + 26 }}" fill="{{ $zoneColors[$area->name] ?? '#D4AF37' }}" font-size="17" font-weight="bold" letter-spacing="3">{{ strtoupper($area->name) }}</text>
                @endforeach

                <g aria-hidden="true">
                    <rect x="{{ $maxX / 2 - 90 }}" y="{{ $maxY - 46 }}" width="180" height="34" rx="6" fill="none" stroke="#F0D78C" stroke-width="2" stroke-dasharray="6 4" />
                    <text x="{{ $maxX / 2 }}" y="{{ $maxY - 23 }}" fill="#F0D78C" font-size="15" text-anchor="middle" letter-spacing="4">ENTRANCE</text>
                </g>

                @foreach($tables as $table)
                    @php
                    $st = $statuses[$table->id];
                    $eligible = $st['eligible'];
                    $maintenance = !$eligible && $st['reason'] === 'maintenance';
                    $fill = $eligible ? 'rgba(212,175,55,0.12)' : ($maintenance ? '#232323' : '#3a2222');
                    $stroke = $eligible ? '#D4AF37' : ($maintenance ? '#8a8a8a' : '#b0574f');
                    $dash = $maintenance ? 'stroke-dasharray="7 5"' : '';
                    $cx = $table->x_pos; $cy = $table->y_pos;
                    @endphp
                    <g @if($eligible)
                           @click="selected = {{ $table->id }}"
                           @keydown.enter.prevent="selected = {{ $table->id }}"
                           @keydown.space.prevent="selected = {{ $table->id }}"
                           tabindex="0" role="button" class="table-seat"
                           aria-label="Table {{ $table->table_number }}, {{ $table->area->name ?? '' }}, seats {{ $table->capacity }}, available"
                        @else
                           aria-disabled="true" opacity="0.8"
                        @endif>
                        <title>Table {{ $table->table_number }} · {{ $table->capacity }} seats · {{ $eligible ? 'Available' : ($reasonLabel[$st['reason']] ?? 'Unavailable') }}</title>
                        @if($table->shape === 'round')
                            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="36" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2.5" {!! $dash !!} />
                        @else
                            <rect x="{{ $cx - 34 }}" y="{{ $cy - 34 }}" width="68" height="68" rx="12" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2.5" {!! $dash !!} />
                        @endif
                        @unless($eligible)
                            <text x="{{ $cx }}" y="{{ $cy + 8 }}" fill="{{ $maintenance ? '#8a8a8a' : '#b0574f' }}" font-size="24" font-weight="bold" text-anchor="middle" aria-hidden="true">{{ $maintenance ? '!' : '×' }}</text>
                        @endunless
                        @if($eligible)
                            <text x="{{ $cx }}" y="{{ $cy - 2 }}" fill="#F5F5F5" font-size="19" font-weight="bold" text-anchor="middle">{{ $table->table_number }}</text>
                            <text x="{{ $cx }}" y="{{ $cy + 19 }}" fill="#B8B8B8" font-size="13" text-anchor="middle">{{ $table->capacity }} seats</text>
                        @endif
                        @if($table->shape === 'round')
                            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="42" fill="none" stroke="#D4AF37" stroke-width="4" x-show="selected === {{ $table->id }}" x-cloak style="filter: drop-shadow(0 0 6px #D4AF37)" />
                        @else
                            <rect x="{{ $cx - 40 }}" y="{{ $cy - 40 }}" width="80" height="80" rx="14" fill="none" stroke="#D4AF37" stroke-width="4" x-show="selected === {{ $table->id }}" x-cloak style="filter: drop-shadow(0 0 6px #D4AF37)" />
                        @endif
                    </g>
                @endforeach
            </svg>

            <ul class="flex flex-wrap gap-x-5 gap-y-2 mt-3 text-xs text-muted px-1" aria-label="Map legend">
                <li class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded border-2 border-gold bg-gold/10" aria-hidden="true"></span>Available</li>
                <li class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded inline-flex items-center justify-center text-[10px] font-bold" style="background:#3a2222;color:#b0574f" aria-hidden="true">×</span>Reserved</li>
                <li class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded inline-flex items-center justify-center text-[10px] font-bold" style="background:#232323;color:#8a8a8a" aria-hidden="true">!</span>Maintenance</li>
                <li class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded-full border-4 border-gold" aria-hidden="true"></span>Selected</li>
            </ul>
        </div>

        <div class="card-lux p-5 h-fit lg:sticky lg:top-20">
            <h2 class="font-display text-xl text-cream">Your table</h2>
            @foreach($tables as $table)
                <div x-show="selected === {{ $table->id }}" x-cloak class="mt-3 text-sm space-y-1.5">
                    <p class="font-display text-3xl text-cream">{{ $table->table_number }}</p>
                    <p class="text-muted">Area: <span class="text-cream">{{ $table->area->name ?? '—' }}</span></p>
                    <p class="text-muted">Seats: <span class="text-cream">{{ $table->capacity }}</span> (your party: {{ $draft['guests'] }})</p>
                    <p><x-status-badge tone="completed">Available for your slot</x-status-badge></p>
                </div>
            @endforeach
            <p x-show="!selected" class="text-muted text-sm mt-3">Select an available table (gold outline) on the plan. Crossed tables are reserved; dashed tables are in maintenance.</p>

            <form method="POST" action="{{ route('reservation.step4') }}" class="mt-5">
                @csrf
                <input type="hidden" name="table_id" :value="selected ?? ''">
                <button type="submit" class="btn-gold w-full" :disabled="!selected">Confirm Table</button>
            </form>
            <a href="{{ route('reservation.step', ['step' => 3]) }}" class="btn-outline-gold w-full mt-3">Back</a>
        </div>
    </div>
</section>
@endsection
