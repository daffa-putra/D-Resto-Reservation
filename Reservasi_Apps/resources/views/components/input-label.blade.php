@props(['value' => null])

<label {{ $attributes->merge(['class' => 'label-lux']) }}>
    {{ $value ?? $slot }}
</label>
