<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#FFFFFF">

        <title>{{ isset($title) ? $title.' · ' : '' }}JelantahSync</title>

        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/logo/simbol.svg" type="image/svg+xml">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=public-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <a href="#konten" class="btn-primary fixed left-3 top-3 z-50 -translate-y-20 focus:translate-y-0">{{ __('Langsung ke isi halaman') }}</a>

        {{-- Dijalankan sebelum menu digambar, juga tiap pindah halaman, supaya status lipat tidak berkedip. --}}
        <script>try { document.documentElement.toggleAttribute('data-lipat', !! localStorage.getItem('menu-lipat')); } catch {}</script>
        <livewire:layout.navigation />

        <main id="konten" tabindex="-1" class="outline-none {{ auth()->user()?->role === 'collector' ? 'pb-20 xl:pb-0' : '' }}">
            @if (isset($header))
                <div class="px-4 pt-5 sm:px-6">{{ $header }}</div>
            @endif
            {{ $slot }}
        </main>

        <x-galat-muat>{{ __('Data gagal dimuat, yang tampil adalah data terakhir. Periksa koneksi, lalu muat ulang.') }}</x-galat-muat>
    </body>
</html>
