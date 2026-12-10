@extends('layouts.admin')

@section('title', ($table->exists ? 'Edit' : 'New').' Table · D’RESTO Admin')
@section('crumb', 'Tables / Form')

@section('content')
<h1 class="font-display text-3xl text-cream">{{ $table->exists ? 'Edit table '.$table->table_number : 'New table' }}</h1>
<p class="text-muted text-sm mt-1">Deactivation, maintenance and capacity cuts are blocked while upcoming bookings exist. Fine-tune position in the floor plan editor.</p>

<form method="POST" action="{{ $table->exists ? route('admin.tables.update', $table) : route('admin.tables.store') }}" class="card-lux p-5 md:p-6 mt-4 grid gap-4 sm:grid-cols-2 text-sm max-w-3xl">
    @csrf @if($table->exists) @method('PUT') @endif
    <div>
        <label class="label-lux" for="table_number">Table number *</label>
        <input id="table_number" name="table_number" type="text" class="input-lux" maxlength="20" value="{{ old('table_number', $table->table_number) }}" required @error('table_number') aria-invalid="true" @enderror>
        @error('table_number')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="area_id">Area *</label>
        <select id="area_id" name="area_id" class="input-lux" required>
            @foreach($areas as $a)
                <option value="{{ $a->id }}" @selected((int) old('area_id', $table->area_id) === $a->id)>{{ $a->name }}{{ $a->is_active ? '' : ' (inactive)' }}</option>
            @endforeach
        </select>
        @error('area_id')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="capacity">Capacity (seats) *</label>
        <input id="capacity" type="number" name="capacity" class="input-lux" min="1" max="50" value="{{ old('capacity', $table->capacity) }}" required @error('capacity') aria-invalid="true" @enderror>
        @error('capacity')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="shape">Shape</label>
        <select id="shape" name="shape" class="input-lux">
            @foreach(['square', 'round'] as $s)
                <option value="{{ $s }}" @selected(old('shape', $table->shape) === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        @error('shape')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="x_pos">X position (0–{{ $canvasW ?? 1200 }})</label>
        <input id="x_pos" type="number" name="x_pos" class="input-lux" min="0" max="{{ $canvasW ?? 1200 }}" value="{{ old('x_pos', $table->x_pos) }}" required>
        @error('x_pos')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="y_pos">Y position (0–{{ $canvasH ?? 800 }})</label>
        <input id="y_pos" type="number" name="y_pos" class="input-lux" min="0" max="{{ $canvasH ?? 800 }}" value="{{ old('y_pos', $table->y_pos) }}" required>
        @error('y_pos')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label-lux" for="operational_status">Operational status</label>
        <select id="operational_status" name="operational_status" class="input-lux">
            @foreach(['available', 'maintenance'] as $s)
                <option value="{{ $s }}" @selected(old('operational_status', $table->operational_status) === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        @error('operational_status')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <label class="flex items-center gap-2.5 text-cream min-h-[44px] cursor-pointer"><input type="checkbox" name="is_active" value="1" class="min-h-[20px] min-w-[20px] accent-gold" @checked(old('is_active', $table->is_active ?? true))> Active</label>
    <div class="sm:col-span-2 flex flex-col sm:flex-row gap-2 pt-1">
        <button class="btn-gold btn-compact sm:w-auto w-full" type="submit">Save Table</button>
        <a href="{{ route('admin.tables.index') }}" class="btn-outline-gold btn-compact sm:w-auto w-full text-center">Cancel</a>
    </div>
</form>
@endsection
