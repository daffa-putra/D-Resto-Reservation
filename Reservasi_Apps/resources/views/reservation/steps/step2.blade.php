@extends('layouts.public')

@section('title', 'Choose a Package · Step 2 · D’RESTO')

@section('content')
<section class="max-w-5xl mx-auto px-4 sm:px-6 pt-10 md:pt-14 pb-10">
    <p class="eyebrow">Reservation</p>
    <h1 class="font-display text-3xl md:text-4xl text-cream mt-2">Choose a package <span class="text-lg text-muted font-sans">(optional)</span></h1>
    <p class="lead text-sm mt-2">Celebrating? Pick a set menu for up to {{ $guests }} {{ $guests == 1 ? 'guest' : 'guests' }} — or skip and choose dishes freely in the next step.</p>
    @include('reservation._progress', ['current' => 2])

    @php
        $pickedDefault = old('package_id', $draft['package_id'] ?? 'UNSET');
        if ($pickedDefault === null) $pickedDefault = '';
        $addonsDefault = old('addons', $addonsSelected ?? []);
        $overInfo = session('over_confirm');
    @endphp

    @error('package_id')
        <div class="mt-4"><x-alert tone="error">{{ $message }}</x-alert></div>
    @enderror

    <form method="POST" action="{{ route('reservation.step2') }}" class="mt-6" id="step2-form"
        x-data="{
            picked: '{{ $pickedDefault }}',
            showOver: {{ $overInfo ? 'true' : 'false' }},
            confirmed: {{ $overInfo ? 'true' : 'false' }},
            over: null,
            maxMap: {{ Js::from($packages->pluck('max_guests', 'id')) }},
            nameMap: {{ Js::from($packages->pluck('name', 'id')) }},
            guests: {{ (int) $guests }},
            trySubmit(e) {
                if (this.picked && this.picked !== '' && this.maxMap[this.picked] !== undefined && this.guests > this.maxMap[this.picked]) {
                    e.preventDefault();
                    this.over = { name: this.nameMap[this.picked], max: this.maxMap[this.picked], guests: this.guests, extra: this.guests - this.maxMap[this.picked] };
                    this.showOver = true;
                    this.$nextTick(() => this.$refs.confirmOver?.focus());
                }
            },
            trapTab(e) {
                const f = [$refs.keepEditing, $refs.confirmOver].filter(Boolean);
                if (!f.length) return;
                const first = f[0], last = f[f.length - 1];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        }">
        @csrf
        <input type="hidden" name="extra_confirm" :value="confirmed ? 1 : 0">
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($packages as $package)
                @php
                $ok = $eligible->contains('id', $package->id);
                $over = $ok && $guests > $package->max_guests;
                $extra = $over ? $guests - $package->max_guests : 0;
                @endphp
                <label @class(['card-lux overflow-hidden flex flex-col transition focus-within:ring-2 focus-within:ring-gold', 'opacity-60' => !$ok, 'has-[:checked]:border-gold has-[:checked]:ring-2 has-[:checked]:ring-gold/60' => $ok])>
                    <x-menu-photo :src="$package->cover_path" :alt="$package->name" :name="$package->name" />
                    <span class="p-4 md:p-5 flex flex-col flex-1">
                        <span class="flex items-start gap-2.5">
                            <input type="radio" name="package_id" value="{{ $package->id }}" x-model="picked" class="mt-1 min-h-[20px] min-w-[20px] accent-gold" @checked((string) $pickedDefault === (string) $package->id) @disabled(!$ok)>
                            <span class="font-display text-lg text-cream leading-snug">{{ $package->name }}</span>
                        </span>
                        <span class="text-gold text-sm font-semibold mt-1">RM {{ number_format($package->price, 2) }} <span class="text-xs text-muted font-normal">· {{ $package->guest_range }}</span></span>
                        <span class="text-muted text-xs mt-1 leading-relaxed">{{ $package->description }}</span>
                        @if(!$ok)
                            <span class="text-red-300 text-xs mt-2">Requires at least {{ $package->min_guests }} guests.</span>
                        @elseif($over)
                            <span class="block rounded-lg border border-gold/40 bg-gold/10 p-2.5 text-xs text-gold-light mt-2.5 leading-relaxed">
                                Your party of {{ $guests }} exceeds this package (max {{ $package->max_guests }}) by {{ $extra }} {{ $extra == 1 ? 'guest' : 'guests' }}.
                                You can continue — group seating and an extra-guest charge apply.
                            </span>
                        @endif
                        @if($package->addons->where('is_active', true)->isNotEmpty())
                            <span class="mt-2.5 border-t border-gold/15 pt-2.5" x-show="picked == '{{ $package->id }}'">
                                <span class="text-xs text-gold font-medium">Add-ons (optional)</span>
                                @foreach($package->addons->where('is_active', true) as $addon)
                                    <label class="mt-1.5 flex items-center gap-2.5 text-xs text-cream min-h-[32px] cursor-pointer">
                                        <input type="checkbox" name="addons[]" value="{{ $addon->id }}" class="min-h-[18px] min-w-[18px] accent-gold" @checked(in_array($addon->id, (array) $addonsDefault))>
                                        <span>{{ $addon->name }} <span class="text-gold-light">+ RM {{ number_format($addon->price, 2) }}</span></span>
                                    </label>
                                @endforeach
                            </span>
                        @endif
                    </span>
                </label>
            @endforeach
        </div>
        <div class="card-lux p-4 md:p-5 mt-5 flex items-center gap-3 cursor-pointer transition focus-within:ring-2 focus-within:ring-gold has-[:checked]:border-gold" @click="picked = ''">
            <input type="radio" name="package_id" value="" id="no-package" class="min-h-[20px] min-w-[20px] accent-gold" x-model="picked" @checked($pickedDefault === '')>
            <label for="no-package" class="text-sm text-cream">Continue without a package <span class="text-muted">— choose your own dishes next (at least one required)</span></label>
        </div>

        {{-- Extra-guest confirmation dialog --}}
        <div x-show="showOver" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="over-title" @keydown.escape.window="showOver = false" @keydown.tab="trapTab($event)">
            <div class="absolute inset-0 bg-ink/80" @click="showOver = false"></div>
            <div class="relative card-lux p-6 max-w-md w-full shadow-pop" x-transition>
                <h2 id="over-title" class="font-display text-xl text-cream">Your party exceeds the package</h2>
                <p class="text-sm text-cream mt-2" x-show="over">
                    The <span class="font-semibold" x-text="over?.name"></span> package covers up to
                    <span x-text="over?.max"></span> guests, but your party is
                    <span x-text="over?.guests"></span> (<span x-text="over?.extra"></span> extra).
                </p>
                @if($overInfo)
                    <p class="text-sm text-cream mt-2">The <strong>{{ $overInfo['package_name'] }}</strong> package covers up to {{ $overInfo['max'] }} guests, but your party is {{ $overInfo['guests'] }} ({{ $overInfo['extra'] }} extra).</p>
                @endif
                <p class="text-sm text-muted mt-2 leading-relaxed">Are you sure you want to continue? In the next step you choose how the extra guests dine: same menu as the package (extra charge follows the package policy) or different dishes.</p>
                <div class="flex flex-col sm:flex-row gap-3 mt-5">
                    <button type="button" x-ref="keepEditing" @click="showOver = false" class="btn-outline-gold btn-compact flex-1">Keep Editing</button>
                    <button type="submit" x-ref="confirmOver" @click="confirmed = true" class="btn-gold btn-compact flex-1">Yes, Continue</button>
                </div>
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-between gap-3 mt-6">
            <a href="{{ route('reservation.step', ['step' => 1]) }}" class="btn-outline-gold sm:w-auto w-full">Back</a>
            <button type="submit" class="btn-gold sm:w-auto w-full" @click="trySubmit($event)">Continue to Menu</button>
        </div>
    </form>
</section>
@endsection
