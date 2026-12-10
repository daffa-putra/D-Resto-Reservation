@extends('layouts.public')

@section('title', 'Choose Dishes · Step 3 · D’RESTO')

@section('content')
<section class="max-w-5xl mx-auto px-4 sm:px-6 pt-10 md:pt-14 pb-10" x-data="{
        subtotal: 0,
        extraMode: '{{ old('extra_mode', $extraMode ?? ($over ? 'same' : '')) }}',
        recalc() {
            this.subtotal = [...document.querySelectorAll('[data-price]')]
                .filter(el => el.offsetParent !== null)
                .reduce((s, el) => s + parseFloat(el.dataset.price) * parseInt(el.value || 0), 0);
        }
    }">
    <p class="eyebrow">Reservation</p>
    <h1 class="font-display text-3xl md:text-4xl text-cream mt-2">
        @if(!$package) Choose your dishes
        @elseif($over) Dishes &amp; extra guests
        @else Add dishes <span class="text-lg text-muted font-sans">(optional)</span>
        @endif
    </h1>
    <p class="lead text-sm mt-2">
        @if(!$package) No package selected — please choose at least one dish for your {{ $guests }} {{ $guests == 1 ? 'guest' : 'guests' }}.
        @elseif($over) Review the optional extras below, then tell us how the {{ $extraGuests }} extra {{ $extraGuests == 1 ? 'guest dines' : 'guests dine' }}.
        @else Anything extra is added on top of your package.
        @endif
    </p>
    @include('reservation._progress', ['current' => 3])

    @if(!$package)
        <div class="rounded-lg border border-gold/30 bg-gold/5 p-4 mt-4 text-sm">
            <p class="text-gold-light font-medium">At least one dish is required</p>
            <p class="text-cream/85 mt-1">Without a package, your total is simply the sum of the dishes you choose.</p>
        </div>
    @endif

    @error('items')
        <div class="mt-4"><x-alert tone="error">{{ $message }}</x-alert></div>
    @enderror
    @error('extra_items')
        <div class="mt-4"><x-alert tone="error">{{ $message }}</x-alert></div>
    @enderror
    @error('extra_mode')
        <div class="mt-4"><x-alert tone="error">{{ $message }}</x-alert></div>
    @enderror

    @if($categories->count() > 1)
        <nav class="mt-5 flex flex-wrap gap-2" aria-label="Dish categories">
            @foreach($categories as $ci => $cat)
                @if($cat->menus->filter(fn($m) => $m->is_available)->isNotEmpty())
                    <a href="#dish-cat-{{ $ci }}" class="px-3.5 py-2 min-h-[40px] inline-flex items-center rounded-full text-xs border border-gold/30 text-gold hover:bg-gold/10 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ $cat->name }}</a>
                @endif
            @endforeach
        </nav>
    @endif

    <form method="POST" action="{{ route('reservation.step3') }}" class="mt-6" x-init="recalc()">
        @csrf

        @if($over && $package)
            @php $mode0 = old('extra_mode', $extraMode ?? 'same'); @endphp
            <fieldset class="rounded-lg border border-gold/30 bg-gold/5 p-4 md:p-5 text-sm">
                <legend class="px-2 font-display text-lg text-cream">Extra guests ({{ $extraGuests }})</legend>
                <p class="text-cream/85">Your party of {{ $guests }} exceeds the {{ $package->name }} package (up to {{ $package->max_guests }}). The package covers the first {{ $package->max_guests }} guests — how should the {{ $extraGuests }} extra {{ $extraGuests == 1 ? 'guest dine' : 'guests dine' }}?</p>
                <div class="grid gap-3 sm:grid-cols-2 mt-3">
                    <label class="card-lux p-3.5 cursor-pointer flex gap-3 transition focus-within:ring-2 focus-within:ring-gold" :class="extraMode === 'same' && 'ring-2 ring-gold/60 border-gold'">
                        <input type="radio" name="extra_mode" value="same" x-model="extraMode" @checked($mode0 === 'same') class="mt-1 min-h-[20px] min-w-[20px] accent-gold">
                        <span class="text-sm"><span class="text-cream font-semibold">Same menu as the package</span><br><span class="text-muted text-xs">An extra-guest charge applies per the package policy ({{ $package->pricing_policy }}).</span></span>
                    </label>
                    <label class="card-lux p-3.5 cursor-pointer flex gap-3 transition focus-within:ring-2 focus-within:ring-gold" :class="extraMode === 'custom' && 'ring-2 ring-gold/60 border-gold'">
                        <input type="radio" name="extra_mode" value="custom" x-model="extraMode" @checked($mode0 === 'custom') class="mt-1 min-h-[20px] min-w-[20px] accent-gold">
                        <span class="text-sm"><span class="text-cream font-semibold">Different dishes</span><br><span class="text-muted text-xs">Choose separate dishes for the extra guests below (at least one required).</span></span>
                    </label>
                </div>
            </fieldset>
        @endif

        <h2 class="font-display text-xl text-cream mt-8 mb-1">{{ !$package ? 'Your dishes' : 'Extra dishes (optional)' }}</h2>
        <p class="field-hint mb-1">{{ !$package ? 'Required — at least one serving.' : 'Served in addition to your package.' }}</p>
        @foreach($categories as $ci => $category)
            @php $visible = $category->menus->filter(fn($m) => $m->is_available); @endphp
            @if($visible->isNotEmpty())
                <h3 id="dish-cat-{{ $ci }}" class="font-display text-lg text-gold mt-6 mb-2 scroll-mt-24">{{ $category->name }}</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach($visible as $menu)
                        @php $q0 = (int) old('items.'.$menu->id, $selected[$menu->id] ?? 0); @endphp
                        <div class="card-lux p-3 flex gap-3 items-center" x-data="{ qty: {{ $q0 }} }">
                            <div class="w-20 h-20 shrink-0 rounded-lg overflow-hidden bg-coal">
                                @if($menu->photo_path && file_exists(public_path('storage/'.$menu->photo_path)))
                                    <img src="{{ asset('storage/'.$menu->photo_path) }}" alt="{{ $menu->name }}" width="160" height="160" class="w-full h-full object-cover" loading="lazy">
                                @else
                                    <span class="w-full h-full flex items-center justify-center font-display text-2xl text-gold/80" aria-hidden="true">{{ strtoupper(mb_substr($menu->name, 0, 1)) }}</span>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-cream text-sm font-medium truncate">{{ $menu->name }}</div>
                                <div class="text-gold text-sm">RM {{ number_format($menu->price, 2) }}</div>
                                <div class="flex items-center gap-2 mt-1.5">
                                    <button type="button" class="w-11 h-11 rounded-lg border border-gold/40 text-gold text-xl leading-none hover:bg-gold/10 transition" :aria-label="'Remove one serving of {{ $menu->name }}'"
                                        @click="qty = Math.max(0, qty - 1); $refs.q.value = qty; recalc()">−</button>
                                    <input x-ref="q" type="number" name="items[{{ $menu->id }}]" :value="qty" min="0" max="20" data-price="{{ $menu->price }}" value="{{ $q0 }}"
                                        class="w-16 h-11 text-center rounded-lg bg-coal border border-gold/25 text-cream text-sm"
                                        @change="qty = Math.min(20, Math.max(0, parseInt($event.target.value || 0))); $event.target.value = qty; recalc()"
                                        aria-label="Servings of {{ $menu->name }}">
                                    <button type="button" class="w-11 h-11 rounded-lg border border-gold/40 text-gold text-xl leading-none hover:bg-gold/10 transition" :aria-label="'Add one serving of {{ $menu->name }}'"
                                        @click="qty = Math.min(20, qty + 1); $refs.q.value = qty; recalc()">+</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endforeach

        @if($over && $package)
        <div x-show="extraMode === 'custom'" x-cloak class="mt-8 border-t border-gold/20 pt-6">
            <h2 class="font-display text-xl text-cream mb-1">Dishes for the {{ $extraGuests }} extra {{ $extraGuests == 1 ? 'guest' : 'guests' }}</h2>
            <p class="field-hint mb-3">Required — at least one serving. These dishes are for the extra guests only.</p>
            @foreach($categories as $category)
                @php $visible = $category->menus->filter(fn($m) => $m->is_available); @endphp
                @if($visible->isNotEmpty())
                    <h3 class="font-display text-lg text-gold mt-5 mb-2">{{ $category->name }}</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach($visible as $menu)
                            @php $qe = (int) old('extra_items.'.$menu->id, $extraSelected[$menu->id] ?? 0); @endphp
                            <div class="card-lux p-3 flex gap-3 items-center border-gold/40" x-data="{ qty: {{ $qe }} }">
                                <div class="w-20 h-20 shrink-0 rounded-lg overflow-hidden bg-coal">
                                    @if($menu->photo_path && file_exists(public_path('storage/'.$menu->photo_path)))
                                        <img src="{{ asset('storage/'.$menu->photo_path) }}" alt="{{ $menu->name }} (extra guest dish)" width="160" height="160" class="w-full h-full object-cover" loading="lazy">
                                    @else
                                        <span class="w-full h-full flex items-center justify-center font-display text-2xl text-gold/80" aria-hidden="true">{{ strtoupper(mb_substr($menu->name, 0, 1)) }}</span>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-cream text-sm font-medium truncate">{{ $menu->name }}</div>
                                    <div class="text-gold text-sm">RM {{ number_format($menu->price, 2) }}</div>
                                    <div class="flex items-center gap-2 mt-1.5">
                                        <button type="button" class="w-11 h-11 rounded-lg border border-gold/40 text-gold text-xl leading-none hover:bg-gold/10 transition" aria-label="Remove one extra-guest serving of {{ $menu->name }}" @click="qty = Math.max(0, qty - 1); $refs.qe.value = qty; recalc()">−</button>
                                        <input x-ref="qe" type="number" name="extra_items[{{ $menu->id }}]" :value="qty" min="0" max="20" data-price="{{ $menu->price }}" value="{{ $qe }}"
                                            class="w-16 h-11 text-center rounded-lg bg-coal border border-gold/25 text-cream text-sm"
                                            @change="qty = Math.min(20, Math.max(0, parseInt($event.target.value || 0))); $event.target.value = qty; recalc()"
                                            aria-label="Extra-guest servings of {{ $menu->name }}">
                                        <button type="button" class="w-11 h-11 rounded-lg border border-gold/40 text-gold text-xl leading-none hover:bg-gold/10 transition" aria-label="Add one extra-guest serving of {{ $menu->name }}" @click="qty = Math.min(20, qty + 1); $refs.qe.value = qty; recalc()">+</button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </div>
        @endif

        <div class="card-lux p-4 mt-6 flex justify-between items-center gap-3 sticky bottom-3 z-10">
            <span class="text-sm text-muted">Estimated subtotal (dishes)</span>
            <span class="font-display text-xl text-gold whitespace-nowrap">RM <span x-text="subtotal.toFixed(2)">0.00</span></span>
        </div>
        <p class="field-hint">Final totals are calculated on the server from menu prices — this is an estimate only.</p>
        <div class="flex flex-col-reverse sm:flex-row sm:justify-between gap-3 mt-6">
            <a href="{{ route('reservation.step', ['step' => 2]) }}" class="btn-outline-gold sm:w-auto w-full">Back</a>
            <button type="submit" class="btn-gold sm:w-auto w-full">Continue to Table</button>
        </div>
    </form>
</section>
@endsection
