<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0B1935">

        <title>{{ isset($title) ? $title.' · ' : '' }}JelantahSync</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fira-sans:400,500,600|fira-code:500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <a href="#konten" class="btn-primary fixed left-3 top-3 z-50 -translate-y-20 focus:translate-y-0">{{ __('Langsung ke isi halaman') }}</a>

        <livewire:layout.navigation />

        <main id="konten" tabindex="-1" class="outline-none lg:pl-60 {{ auth()->user()?->role === 'collector' ? 'pb-20 lg:pb-0' : '' }}">
            @if (isset($header))
                <div class="px-4 pt-5 sm:px-6">{{ $header }}</div>
            @endif
            {{ $slot }}
        </main>
    </body>
</html>
