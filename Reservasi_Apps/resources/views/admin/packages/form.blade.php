@extends('layouts.admin')

@section('title', ($package->exists ? 'Edit' : 'New').' Package · D’RESTO Admin')
@section('crumb', 'Packages / Form')

@section('content')
<div x-data="{ confirmOpen: false, confirmTitle: '', confirmMessage: '', confirmLabel: 'Delete', confirmAction: '', confirmMethod: 'DELETE', confirmExtra: null }">
<h1 class="font-display text-3xl text-cream">{{ $package->exists ? 'Edit' : 'New' }} package</h1>
<p class="text-muted text-sm mt-1">Guest ranges gate eligibility; the pricing policy drives extra-guest charges for over-sized parties.</p>

<form method="POST" action="{{ $package->exists ? route('admin.packages.update', $package) : route('admin.packages.store') }}" enctype="multipart/form-data" class="card-lux p-5 md:p-6 mt-4 space-y-4 text-sm max-w-2xl" x-data="{ preview: null }">
    @csrf @if($package->exists) @method('PUT') @endif
    <div>
        <label class="label-lux" for="name">Name *</label>
        <input id="name" name="name" type="text" class="input-lux" maxlength="100" value="{{ old('name', $package->name) }}" required @error('name') aria-invalid="true" @enderror>
        @error('name')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="description">Description</label>
        <textarea id="description" name="description" rows="2" maxlength="1000" class="input-lux">{{ old('description', $package->description) }}</textarea>
        @error('description')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
            <label class="label-lux" for="price">Price (RM) *</label>
            <input id="price" type="number" name="price" class="input-lux" min="0" max="99999.99" step="0.01" value="{{ old('price', $package->price) }}" required @error('price') aria-invalid="true" @enderror>
            @error('price')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label-lux" for="min_guests">Min guests *</label>
            <input id="min_guests" type="number" name="min_guests" class="input-lux" min="1" max="100" value="{{ old('min_guests', $package->min_guests ?? 2) }}" required>
            @error('min_guests')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label-lux" for="max_guests">Max guests *</label>
            <input id="max_guests" type="number" name="max_guests" class="input-lux" min="1" max="100" value="{{ old('max_guests', $package->max_guests ?? 2) }}" required>
            @error('max_guests')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
            <label class="label-lux" for="pricing_policy">Pricing policy *</label>
            <select id="pricing_policy" name="pricing_policy" class="input-lux" required>
                @foreach(\App\Models\Package::PRICING_POLICIES as $policy)
                    <option value="{{ $policy }}" @selected(old('pricing_policy', $package->pricing_policy ?? 'included') === $policy)>{{ $policy === 'per_guest' ? 'per_guest (extra × n)' : ($policy === 'flat_setup' ? 'flat_setup (once)' : $policy) }}</option>
                @endforeach
            </select>
            @error('pricing_policy')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label-lux" for="extra_guest_price">Extra / guest (RM)</label>
            <input id="extra_guest_price" type="number" name="extra_guest_price" class="input-lux" min="0" max="99999.99" step="0.01" value="{{ old('extra_guest_price', $package->extra_guest_price) }}" placeholder="e.g. 89.00">
            @error('extra_guest_price')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label-lux" for="setup_fee">Flat setup (RM)</label>
            <input id="setup_fee" type="number" name="setup_fee" class="input-lux" min="0" max="99999.99" step="0.01" value="{{ old('setup_fee', $package->setup_fee) }}" placeholder="e.g. 150.00">
            @error('setup_fee')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <p class="field-hint">Surcharge applies only above max guests. Keep policy `included` for fixed-size packages (2–2).</p>
    <div>
        <label class="label-lux" for="inclusions">Inclusions</label>
        <textarea id="inclusions" name="inclusions" rows="2" maxlength="1000" class="input-lux">{{ old('inclusions', $package->inclusions) }}</textarea>
        @error('inclusions')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <span class="label-lux" id="cover-label">Cover image</span>
        <div class="flex items-start gap-3">
            <span class="w-24 h-24 rounded-lg overflow-hidden bg-coal border border-gold/20 shrink-0" role="img" aria-label="Current package cover">
                @if($package->cover_path && file_exists(public_path('storage/'.$package->cover_path)))
                    <img src="{{ asset('storage/'.$package->cover_path) }}" alt="{{ $package->name }}" width="192" height="192" class="w-full h-full object-cover" x-show="!preview">
                @endif
                <img class="w-full h-full object-cover" alt="New cover preview" x-show="preview" :src="preview" x-cloak>
            </span>
            <span class="flex-1 min-w-0">
                <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="input-lux" @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" aria-labelledby="cover-label" @error('cover') aria-invalid="true" @enderror>
                <span class="field-hint">JPG, PNG or WebP, max 2 MB.</span>
                @if($package->cover_path)
                    <label class="flex items-center gap-2 text-cream text-xs mt-2 min-h-[32px] cursor-pointer"><input type="checkbox" name="remove_cover" value="1" class="min-h-[18px] min-w-[18px] accent-gold"> Remove current cover</label>
                @endif
            </span>
        </div>
        @error('cover')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <label class="flex items-center gap-2.5 text-cream min-h-[44px] cursor-pointer"><input type="checkbox" name="is_active" value="1" class="min-h-[20px] min-w-[20px] accent-gold" @checked(old('is_active', $package->is_active ?? true))> Active</label>
    <div class="flex flex-col sm:flex-row gap-2 pt-1">
        <button class="btn-gold btn-compact sm:w-auto w-full" type="submit">Save Package</button>
        <a href="{{ route('admin.packages.index') }}" class="btn-outline-gold btn-compact sm:w-auto w-full text-center">Cancel</a>
    </div>
</form>

@if($package->exists)
    <section class="card-lux p-5 md:p-6 mt-4 max-w-2xl text-sm" aria-labelledby="addons-h">
        <h2 id="addons-h" class="font-display text-xl text-cream">Add-ons</h2>
        <ul class="mt-3 space-y-3">
            @forelse($package->addons as $addon)
                <li class="rounded-lg border border-gold/15 p-3">
                    <form method="POST" action="{{ route('admin.packages.addons.update', [$package, $addon]) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @csrf @method('PATCH')
                        <input name="name" value="{{ $addon->name }}" maxlength="100" required class="input-lux" aria-label="Add-on name for {{ $addon->name }}">
                        <span class="grid grid-cols-2 gap-2">
                            <input name="price" type="number" min="0" max="99999.99" step="0.01" value="{{ $addon->price }}" required class="input-lux" aria-label="Add-on price for {{ $addon->name }}">
                            <label class="flex items-center gap-2 text-cream text-xs min-h-[44px] cursor-pointer"><input type="checkbox" name="is_active" value="1" class="min-h-[18px] min-w-[18px] accent-gold" @checked($addon->is_active)> Active</label>
                        </span>
                        <input name="description" value="{{ $addon->description }}" maxlength="500" placeholder="Description (optional)" class="input-lux sm:col-span-2" aria-label="Add-on description for {{ $addon->name }}">
                        <span class="flex flex-col sm:flex-row gap-2 sm:col-span-2">
                            <button class="btn-outline-gold btn-compact sm:w-auto w-full" type="submit">Save Add-on</button>
                            <button type="button" class="btn-danger btn-compact sm:w-auto w-full"
                                @click="confirmTitle = 'Delete add-on {{ $addon->name }}?'; confirmMessage = 'This cannot be undone.'; confirmLabel = 'Delete Add-on'; confirmAction = '{{ route('admin.packages.addons.destroy', [$package, $addon]) }}'; confirmMethod = 'DELETE'; confirmExtra = null; confirmOpen = true">Delete</button>
                        </span>
                    </form>
                </li>
            @empty
                <li class="text-muted">No add-ons yet.</li>
            @endforelse
        </ul>
        <form method="POST" action="{{ route('admin.packages.addons.store', $package) }}" class="mt-4 grid grid-cols-1 sm:grid-cols-[1fr_140px_auto] gap-2 items-end">
            @csrf
            <span><label class="label-lux" for="new-addon-name">New add-on</label><input id="new-addon-name" name="name" maxlength="100" required class="input-lux" placeholder="Name"></span>
            <span><label class="label-lux" for="new-addon-price">Price RM</label><input id="new-addon-price" name="price" type="number" min="0" step="0.01" required class="input-lux" placeholder="0.00"></span>
            <button class="btn-gold btn-compact sm:w-auto w-full" type="submit">Add</button>
        </form>
    </section>
@endif
@include('admin._confirm-dialog')
</div>
@endsection
