@extends('layouts.admin')

@section('title', ($category->exists ? 'Edit' : 'New').' Category · D’RESTO Admin')
@section('crumb', 'Menu Categories / Form')

@section('content')
<h1 class="font-display text-3xl text-cream">{{ $category->exists ? 'Edit' : 'New' }} category</h1>

<form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="card-lux p-5 md:p-6 mt-4 space-y-4 text-sm max-w-2xl">
    @csrf @if($category->exists) @method('PUT') @endif
    <div>
        <label class="label-lux" for="name">Name *</label>
        <input id="name" name="name" type="text" class="input-lux" maxlength="80" value="{{ old('name', $category->name) }}" required @error('name') aria-invalid="true" @enderror>
        @error('name')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="description">Description</label>
        <textarea id="description" name="description" rows="2" maxlength="500" class="input-lux">{{ old('description', $category->description) }}</textarea>
        @error('description')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <label class="label-lux" for="display_order">Display order *</label>
            <input id="display_order" type="number" name="display_order" class="input-lux" min="0" max="999" value="{{ old('display_order', $category->display_order ?? 0) }}" required>
            @error('display_order')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2.5 text-cream min-h-[44px] cursor-pointer sm:pt-6"><input type="checkbox" name="is_active" value="1" class="min-h-[20px] min-w-[20px] accent-gold" @checked(old('is_active', $category->is_active ?? true))> Active</label>
    </div>
    <div class="flex flex-col sm:flex-row gap-2 pt-1">
        <button class="btn-gold btn-compact sm:w-auto w-full" type="submit">Save Category</button>
        <a href="{{ route('admin.categories.index') }}" class="btn-outline-gold btn-compact sm:w-auto w-full text-center">Cancel</a>
    </div>
</form>
@endsection
