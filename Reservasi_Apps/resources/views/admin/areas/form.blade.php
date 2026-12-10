@extends('layouts.admin')

@section('title', ($area->exists ? 'Edit' : 'New').' Area · D’RESTO Admin')
@section('crumb', 'Areas / Form')

@section('content')
<h1 class="font-display text-3xl text-cream">{{ $area->exists ? 'Edit' : 'New' }} area</h1>
<p class="text-muted text-sm mt-1">Deactivation requires zero active tables; deletion requires zero tables. Move tables first.</p>

<form method="POST" action="{{ $area->exists ? route('admin.areas.update', $area) : route('admin.areas.store') }}" enctype="multipart/form-data" class="card-lux p-5 md:p-6 mt-4 space-y-4 text-sm max-w-2xl" x-data="{ preview: null }">
    @csrf @if($area->exists) @method('PUT') @endif
    <div>
        <label class="label-lux" for="name">Name *</label>
        <input id="name" name="name" type="text" class="input-lux" maxlength="60" value="{{ old('name', $area->name) }}" required @error('name') aria-invalid="true" @enderror>
        @error('name')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="description">Description</label>
        <textarea id="description" name="description" rows="2" maxlength="500" class="input-lux">{{ old('description', $area->description) }}</textarea>
        @error('description')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <span class="label-lux" id="photo-label">Illustrative photo <span class="text-muted font-normal">(shown on group area selection)</span></span>
        <div class="flex items-start gap-3">
            <span class="w-24 h-24 rounded-lg overflow-hidden bg-coal border border-gold/20 shrink-0" role="img" aria-label="Current area photo">
                @if($area->photo_path && file_exists(public_path('storage/'.$area->photo_path)))
                    <img src="{{ asset('storage/'.$area->photo_path) }}" alt="{{ $area->name }}" width="192" height="192" class="w-full h-full object-cover" x-show="!preview">
                @endif
                <img class="w-full h-full object-cover" alt="New photo preview" x-show="preview" :src="preview" x-cloak>
            </span>
            <span class="flex-1 min-w-0">
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="input-lux" @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" aria-labelledby="photo-label" @error('photo') aria-invalid="true" @enderror>
                <span class="field-hint">JPG, PNG or WebP, max 2 MB. Illustrative reference only.</span>
                @if($area->photo_path)
                    <label class="flex items-center gap-2 text-cream text-xs mt-2 min-h-[32px] cursor-pointer"><input type="checkbox" name="remove_photo" value="1" class="min-h-[18px] min-w-[18px] accent-gold"> Remove current photo</label>
                @endif
            </span>
        </div>
        @error('photo')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <label class="label-lux" for="display_order">Display order *</label>
            <input id="display_order" type="number" name="display_order" class="input-lux" min="0" max="999" value="{{ old('display_order', $area->display_order ?? 0) }}" required>
            @error('display_order')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2.5 text-cream min-h-[44px] cursor-pointer sm:pt-6"><input type="checkbox" name="is_active" value="1" class="min-h-[20px] min-w-[20px] accent-gold" @checked(old('is_active', $area->is_active ?? true))> Active</label>
    </div>
    <div class="flex flex-col sm:flex-row gap-2 pt-1">
        <button class="btn-gold btn-compact sm:w-auto w-full" type="submit">Save Area</button>
        <a href="{{ route('admin.areas.index') }}" class="btn-outline-gold btn-compact sm:w-auto w-full text-center">Cancel</a>
    </div>
</form>
@endsection
