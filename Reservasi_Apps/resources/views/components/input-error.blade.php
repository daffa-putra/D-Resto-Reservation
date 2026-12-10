@props(['messages' => null])

@if ($messages && count((array) $messages))
    <ul {{ $attributes->merge(['class' => 'text-sm text-red-300 space-y-1']) }} role="alert">
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
