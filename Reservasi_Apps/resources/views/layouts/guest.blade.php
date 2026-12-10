<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', "D'RESTO") }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-ink text-cream">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0">
            <a href="/" class="font-display text-3xl text-gold tracking-wide">D’RESTO</a>
            <p class="text-muted text-xs tracking-[0.25em] mt-1">ADMIN ACCESS</p>
            <div class="w-full sm:max-w-md mt-6 px-6 py-6 card-lux overflow-hidden">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
