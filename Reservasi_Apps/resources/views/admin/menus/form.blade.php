@extends('layouts.admin')

@section('title', ($menu->exists ? 'Edit' : 'New').' Menu · D’RESTO Admin')
@section('crumb', 'Menus / Form')

@section('content')
<h1 class="font-display text-3xl text-cream">{{ $menu->exists ? 'Edit' : 'New' }} dish</h1>
@if($menu->exists && $menu->reservationItems()->exists())
    <p class="text-muted text-sm mt-1">Appears in {{ $menu->reservationItems()->count() }} past booking(s) — price and name snapshots there stay frozen whatever you change here.</p>
@endif

<form method="POST" action="{{ $menu->exists ? route('admin.menus.update', $menu) : route('admin.menus.store') }}" enctype="multipart/form-data" class="card-lux p-5 md:p-6 mt-4 space-y-4 text-sm max-w-2xl" x-data="{ preview: null }">
    @csrf @if($menu->exists) @method('PUT') @endif
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <label class="label-lux" for="name">Name *</label>
            <input id="name" name="name" type="text" class="input-lux" maxlength="100" value="{{ old('name', $menu->name) }}" required @error('name') aria-invalid="true" @enderror>
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label-lux" for="category_id">Category *</label>
            <select id="category_id" name="category_id" class="input-lux" required>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" @selected((int) old('category_id', $menu->category_id) === $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
            @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label class="label-lux" for="description">Description</label>
        <textarea id="description" name="description" rows="2" maxlength="1000" class="input-lux">{{ old('description', $menu->description) }}</textarea>
        @error('description')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="price">Price (RM) *</label>
        <input id="price" type="number" name="price" class="input-lux" min="0" max="9999.99" step="0.01" value="{{ old('price', $menu->price) }}" required @error('price') aria-invalid="true" @enderror>
        @error('price')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <span class="label-lux" id="dish-photo-label">Photo</span>
        <div class="flex items-start gap-3">
            <span class="w-24 h-24 rounded-lg overflow-hidden bg-coal border border-gold/20 shrink-0" role="img" aria-label="Current dish photo">
                @if($menu->photo_path && file_exists(public_path('storage/'.$menu->photo_path)))
                    <img id="current-photo" src="{{ asset('storage/'.$menu->photo_path) }}" alt="{{ $menu->name }}" width="192" height="192" class="w-full h-full object-cover" x-show="!preview">
                @endif
                <img class="w-full h-full object-cover" alt="New photo preview" x-show="preview" :src="preview" x-cloak>
            </span>
            <span class="flex-1 min-w-0">
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="input-lux" @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" aria-labelledby="dish-photo-label" @error('photo') aria-invalid="true" @enderror>
                <span class="field-hint">JPG, PNG or WebP, max 2 MB. Replacing deletes only this dish’s previous file.</span>
                @if($menu->photo_path)
                    <label class="flex items-center gap-2 text-cream text-xs mt-2 min-h-[32px] cursor-pointer"><input type="checkbox" name="remove_photo" value="1" class="min-h-[18px] min-w-[18px] accent-gold"> Remove current photo</label>
                @endif
            </span>
        </div>
        @error('photo')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="flex flex-col sm:flex-row gap-2 sm:gap-5">
        <label class="flex items-center gap-2.5 text-cream min-h-[44px] cursor-pointer"><input type="checkbox" name="is_available" value="1" class="min-h-[20px] min-w-[20px] accent-gold" @checked(old('is_available', $menu->is_available ?? true))> Available to order</label>
        <label class="flex items-center gap-2.5 text-cream min-h-[44px] cursor-pointer"><input type="checkbox" name="is_active" value="1" class="min-h-[20px] min-w-[20px] accent-gold" @checked(old('is_active', $menu->is_active ?? true))> Active</label>
    </div>
    <div class="flex flex-col sm:flex-row gap-2 pt-1">
        <button class="btn-gold btn-compact sm:w-auto w-full" type="submit">Save Dish</button>
        <a href="{{ route('admin.menus.index') }}" class="btn-outline-gold btn-compact sm:w-auto w-full text-center">Cancel</a>
    </div>
</form>
@endsection
