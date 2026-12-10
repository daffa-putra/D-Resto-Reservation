@extends('layouts.admin')

@section('title', 'Floor Plan Editor · D’RESTO Admin')
@section('crumb', 'Areas & Floor Plan / Editor')

@section('content')
<div class="flex items-center justify-between gap-3 flex-wrap">
    <div>
        <h1 class="font-display text-3xl text-cream">Floor Plan Editor</h1>
        <p class="text-muted text-sm mt-1">Drag tables to reposition. Saving updates the customer booking plan immediately.</p>
    </div>
    <a href="{{ route('admin.areas.index') }}" class="btn-outline-gold btn-compact">← Areas</a>
</div>

<div x-data="floorPlanEditor()" x-init="init()" class="grid gap-4 lg:grid-cols-3 mt-4">
    <div class="lg:col-span-2 card-lux p-3">
        @if($tables->isEmpty())
            <x-empty-state title="No tables to arrange" hint="Create tables first — they will appear on this canvas." />
        @else
        <div class="flex flex-wrap items-center justify-between gap-2 px-1 pb-2">
            <p class="text-xs text-muted">Drag to move · arrow keys nudge · Shift = 10px steps</p>
            <div class="flex items-center gap-1.5" role="group" aria-label="Canvas zoom">
                <button type="button" @click="zoom = Math.max(1, +(zoom - 0.25).toFixed(2))" class="min-h-[36px] min-w-[36px] rounded-lg border border-gold/30 text-gold hover:bg-gold/10 transition text-lg leading-none" aria-label="Zoom out">−</button>
                <span class="text-xs text-muted tabular-nums w-12 text-center" x-text="Math.round(zoom * 100) + '%'"></span>
                <button type="button" @click="zoom = Math.min(2, +(zoom + 0.25).toFixed(2))" class="min-h-[36px] min-w-[36px] rounded-lg border border-gold/30 text-gold hover:bg-gold/10 transition text-lg leading-none" aria-label="Zoom in">+</button>
                <button type="button" @click="zoom = 1" class="min-h-[36px] px-3 rounded-lg border border-cream/20 text-xs text-muted hover:text-cream transition">Reset view</button>
            <button type="button" @click="zoom = Math.min(1, Math.max(0.25, Math.floor(((document.getElementById('fp-wrap')?.clientWidth || W) / W) * 100) / 100))" class="min-h-[36px] px-3 rounded-lg border border-cream/20 text-xs text-muted hover:text-cream transition" title="Fit the whole canvas on screen">Fit</button>
            </div>
        </div>
        <div class="overflow-auto rounded-lg bg-ink max-h-[70vh]" id="fp-wrap">
        <svg id="fp-canvas" viewBox="0 0 {{ $canvasW }} {{ $canvasH }}" :style="{ width: ({{ $canvasW }} * zoom) + 'px', height: 'auto', maxWidth: 'none' }" class="h-auto select-none" role="application" aria-label="Floor plan editor canvas">
            <defs>
                <pattern id="fp-grid" width="40" height="40" patternUnits="userSpaceOnUse">
                    <path d="M 40 0 L 0 0 0 40" fill="none" stroke="#D4AF37" stroke-opacity="0.07" stroke-width="1" />
                </pattern>
            </defs>
            <rect x="0" y="0" width="{{ $canvasW }}" height="{{ $canvasH }}" fill="url(#fp-grid)" />
            <rect x="0" y="0" width="{{ $canvasW }}" height="{{ $canvasH }}" fill="none" stroke="#D4AF37" stroke-opacity="0.25" stroke-width="2" />
            <g aria-hidden="true">
                <rect x="{{ $canvasW / 2 - 90 }}" y="{{ $canvasH - 46 }}" width="180" height="34" rx="6" fill="none" stroke="#F0D78C" stroke-width="2" stroke-dasharray="6 4" />
                <text x="{{ $canvasW / 2 }}" y="{{ $canvasH - 23 }}" fill="#F0D78C" font-size="15" text-anchor="middle" letter-spacing="4">ENTRANCE</text>
            </g>
            {{-- NOTE: no <template x-for> / <template x-if> inside <svg>:
                 <template> is not a real HTMLTemplateElement when parsed
                 inside SVG, so Alpine cannot read .content/.children and
                 loop variables (t) leak as undefined. Tables are rendered
                 server-side with @foreach; each <g> binds to the central
                 JS state via tableById(). Visibility uses x-show (safe). --}}
            @foreach($tables as $t)
                <g :transform="`translate(${tableById({{ $t->id }}).x},${tableById({{ $t->id }}).y})`"
                   @pointerdown="grab($event, tableById({{ $t->id }}))" tabindex="0" role="button"
                   :aria-label="`Table ${tableById({{ $t->id }}).number}, ${tableById({{ $t->id }}).area}, seats ${tableById({{ $t->id }}).capacity}. Press arrows to nudge.`"
                   @keydown="nudge($event, tableById({{ $t->id }}))" class="cursor-grab" style="touch-action:none">
                    <title x-text="`Table ${tableById({{ $t->id }}).number} · (${Math.round(tableById({{ $t->id }}).x)}, ${Math.round(tableById({{ $t->id }}).y)})`"></title>
                    <circle r="36" x-show="tableById({{ $t->id }}).shape === 'round'" :fill="tableById({{ $t->id }}).id === selectedId ? '#8a6d1f' : '#2a2a2a'" stroke="#D4AF37" :stroke-width="tableById({{ $t->id }}).id === selectedId ? 5 : 2" />
                    <rect x="-34" y="-34" width="68" height="68" rx="12" x-show="tableById({{ $t->id }}).shape !== 'round'" :fill="tableById({{ $t->id }}).id === selectedId ? '#8a6d1f' : '#2a2a2a'" stroke="#D4AF37" :stroke-width="tableById({{ $t->id }}).id === selectedId ? 5 : 2" />
                    <text y="-2" fill="#F5F5F5" font-size="19" font-weight="bold" text-anchor="middle" x-text="tableById({{ $t->id }}).number" style="pointer-events:none"></text>
                    <text y="19" fill="#B8B8B8" font-size="13" text-anchor="middle" x-text="tableById({{ $t->id }}).capacity + ' seats'" style="pointer-events:none"></text>
                </g>
            @endforeach
        </svg>
        </div>
        <div class="flex flex-wrap items-center gap-3 mt-3 text-xs text-muted px-1">
            <label class="inline-flex items-center gap-1.5 min-h-[32px] cursor-pointer"><input type="checkbox" x-model="snap" class="min-h-[18px] min-w-[18px] accent-gold"> Snap to 10px grid</label>
            <span x-text="dirty ? '● Unsaved changes' : '✓ All changes saved'" :class="dirty ? 'text-gold-light' : 'text-emerald-300'"></span>
        </div>
        <div x-show="overlapCount > 0" x-cloak class="mt-2 text-sm p-2.5 rounded-lg border border-red-400/40 text-red-200 bg-red-400/10" role="alert">
            <span x-text="overlapCount"></span> overlapping table pair(s) detected — tables may visually collide for guests. Saving is still allowed.
        </div>
        <div x-show="notice" x-cloak class="mt-2 text-sm p-2.5 rounded-lg border" :class="noticeOk ? 'text-emerald-200 border-emerald-400/40 bg-emerald-400/10' : 'text-red-200 border-red-400/40 bg-red-400/10'" x-text="notice" role="status"></div>
        @endif
    </div>

    <div class="card-lux p-5 h-fit lg:sticky lg:top-20 text-sm">
        <h2 class="font-display text-xl text-cream">Table panel</h2>
        <template x-if="selected">
            <div class="mt-3 space-y-3">
                <p class="font-display text-3xl text-cream" x-text="selected.number"></p>
                <p class="text-muted">Area: <span class="text-cream" x-text="selected.area"></span> · Seats: <span class="text-cream" x-text="selected.capacity"></span></p>
                <div class="grid grid-cols-2 gap-2">
                    <label>X (0–{{ $canvasW }})<input type="number" min="0" max="{{ $canvasW }}" x-model.number="selected.x" @change="clampSel()" class="input-lux" aria-label="Table X position"></label>
                    <label>Y (0–{{ $canvasH }})<input type="number" min="0" max="{{ $canvasH }}" x-model.number="selected.y" @change="clampSel()" class="input-lux" aria-label="Table Y position"></label>
                </div>
                <label>Shape
                    <select x-model="selected.shape" @change="markDirty()" class="input-lux">
                        <option value="square">Square</option>
                        <option value="round">Round</option>
                    </select>
                </label>
                <p class="text-xs text-muted">Tip: drag on canvas, type coordinates, or focus a table and use arrow keys (Shift = 10px).</p>
            </div>
        </template>
        <p x-show="!selected" class="text-muted mt-3">Click a table to select it. Coordinates shown here update live while dragging.</p>
        <div class="mt-4 space-y-2">
            <button @click="save()" :disabled="!dirty || saving" :class="{ 'opacity-40 cursor-not-allowed': !dirty || saving }" class="btn-gold w-full btn-compact" :aria-busy="saving" x-text="saving ? 'Saving…' : 'Save Positions'">Save Positions</button>
            <button @click="resetOpen = true" :disabled="!dirty" :class="{ 'opacity-40 cursor-not-allowed': !dirty }" class="btn-outline-gold w-full btn-compact">Reset Unsaved Changes</button>
        </div>
        <div x-show="resetOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="fp-reset-title" @keydown.escape.window="resetOpen = false">
            <div class="absolute inset-0 bg-ink/80" @click="resetOpen = false"></div>
            <div class="relative card-lux p-6 max-w-sm w-full shadow-pop" x-transition>
                <h2 id="fp-reset-title" class="font-display text-xl text-cream">Discard unsaved moves?</h2>
                <p class="text-sm text-muted mt-2">All tables return to their last saved positions.</p>
                <div class="flex flex-col sm:flex-row gap-3 mt-5">
                    <button type="button" @click="resetOpen = false" class="btn-outline-gold btn-compact flex-1">Keep Editing</button>
                    <button type="button" @click="reset(); resetOpen = false" class="btn-danger btn-compact flex-1">Discard Moves</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function floorPlanEditor() {
    const W = {{ $canvasW }}, H = {{ $canvasH }};
    return {
        tables: {!! $tablesJson !!},
        byId: {},
        selectedId: null, snap: true, dirty: false, saving: false, notice: '', noticeOk: true,
        zoom: 1, resetOpen: false, overlapCount: 0,
        drag: null,
        init() {
            this.tables.forEach(t => { t.origX = t.x; t.origY = t.y; t.origShape = t.shape; this.byId[t.id] = t; });
            // Fit the whole canvas on small screens; users can zoom in to edit precisely.
            const wrapW = document.getElementById('fp-wrap')?.clientWidth || W;
            this.zoom = Math.min(1, Math.max(0.25, Math.floor((wrapW / W) * 100) / 100));
            this.checkOverlap();
        },
        get selected() { return this.byId[this.selectedId] || null; },
        tableById(id) { return this.byId[id]; },
        svgPoint(evt) {
            const svg = document.getElementById('fp-canvas');
            const pt = new DOMPoint(evt.clientX, evt.clientY);
            return pt.matrixTransform(svg.getScreenCTM().inverse());
        },
        grab(evt, t) {
            this.selectedId = t.id;
            const p = this.svgPoint(evt);
            this.drag = { id: t.id, dx: t.x - p.x, dy: t.y - p.y, el: evt.currentTarget };
            try { this.drag.el.setPointerCapture(evt.pointerId); } catch (e) {}
            const move = (e) => {
                if (!this.drag) return;
                const q = this.svgPoint(e);
                let nx = Math.min(W, Math.max(0, q.x + this.drag.dx));
                let ny = Math.min(H, Math.max(0, q.y + this.drag.dy));
                if (this.snap) { nx = Math.round(nx / 10) * 10; ny = Math.round(ny / 10) * 10; }
                t.x = Math.round(nx); t.y = Math.round(ny);
                this.markDirty();
            };
            const up = () => {
                this.drag = null;
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', up);
            };
            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', up);
            evt.preventDefault();
        },
        nudge(evt, t) {
            const step = evt.shiftKey ? 10 : 2;
            let handled = true;
            if (evt.key === 'ArrowLeft') t.x = Math.max(0, t.x - step);
            else if (evt.key === 'ArrowRight') t.x = Math.min(W, t.x + step);
            else if (evt.key === 'ArrowUp') t.y = Math.max(0, t.y - step);
            else if (evt.key === 'ArrowDown') t.y = Math.min(H, t.y + step);
            else if (evt.key === 'Enter' || evt.key === ' ') this.selectedId = t.id;
            else handled = false;
            if (handled) { evt.preventDefault(); this.selectedId = t.id; this.markDirty(); }
        },
        clampSel() {
            const t = this.selected;
            if (!t) return;
            t.x = Math.min(W, Math.max(0, Math.round(t.x || 0)));
            t.y = Math.min(H, Math.max(0, Math.round(t.y || 0)));
            this.markDirty();
        },
        markDirty() {
            this.dirty = this.tables.some(t => t.x !== t.origX || t.y !== t.origY || t.shape !== t.origShape);
            this.checkOverlap();
        },
        checkOverlap() {
            // Tables are ~72px wide; flag pairs closer than 60px centre-to-centre.
            let pairs = 0;
            for (let i = 0; i < this.tables.length; i++) {
                for (let j = i + 1; j < this.tables.length; j++) {
                    const a = this.tables[i], b = this.tables[j];
                    const dx = a.x - b.x, dy = a.y - b.y;
                    if (Math.sqrt(dx * dx + dy * dy) < 60) pairs++;
                }
            }
            this.overlapCount = pairs;
        },
        reset() {
            this.tables.forEach(t => { t.x = t.origX; t.y = t.origY; t.shape = t.origShape; });
            this.dirty = false; this.notice = ''; this.checkOverlap();
        },
        async save() {
            this.saving = true; this.notice = '';
            try {
                const res = await fetch('{{ route('admin.floor-plan.update') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ tables: this.tables.map(t => ({ id: t.id, x: Math.round(t.x), y: Math.round(t.y), shape: t.shape })) }),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) throw new Error(data.message || 'Save rejected by server.');
                this.tables.forEach(t => { t.origX = t.x; t.origY = t.y; t.origShape = t.shape; });
                this.dirty = false;
                this.notice = `Saved ${data.updated} table position(s). Customer plan updated.`;
                this.noticeOk = true;
            } catch (e) {
                this.notice = e.message || 'Save failed.';
                this.noticeOk = false;
            } finally { this.saving = false; }
        },
    };
}
</script>
@endsection
