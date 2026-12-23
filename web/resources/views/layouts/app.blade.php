<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#FFFFFF">

        <title>{{ isset($title) ? $title.' · ' : '' }}JelantahSync</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=public-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <a href="#konten" class="btn-primary fixed left-3 top-3 z-50 -translate-y-20 focus:translate-y-0">{{ __('Langsung ke isi halaman') }}</a>

        {{-- Dijalankan sebelum dan sesudah menu digambar, juga tiap pindah halaman, supaya status tersimpan tidak berkedip. --}}
        <script>try { document.documentElement.toggleAttribute('data-lipat', !! localStorage.getItem('menu-lipat')); } catch {}</script>
        <livewire:layout.navigation />
        <script>try { JSON.parse(localStorage.getItem('menu-grup') || '[]').forEach((g) => document.querySelector(`[data-grup="${CSS.escape(g)}"]`)?.setAttribute('aria-expanded', 'true')); } catch {}</script>

        <main id="konten" tabindex="-1" class="outline-none {{ auth()->user()?->role === 'collector' ? 'pb-20 xl:pb-0' : '' }}">
            @if (isset($header))
                <div class="px-4 pt-5 sm:px-6">{{ $header }}</div>
            @endif
            {{ $slot }}
        </main>

        {{-- Gagal terhubung saat memuat ulang data: pesan di sini, isi halaman terakhir tetap tampil. --}}
        <div x-data="{ gagal: false }" x-on:muat-gagal.window="gagal = true" x-on:muat-pulih.window="gagal = false" x-on:livewire:navigated.window="gagal = false" role="alert" class="fixed inset-x-4 bottom-20 z-50 lg:bottom-4 lg:left-auto lg:right-4">
            <div x-show="gagal" x-cloak x-transition.opacity.duration.200ms class="panel flex items-center gap-3 p-3 pl-4 text-sm lg:w-[440px]">
                <x-icon name="offline" class="h-5 w-5 text-status-red" />
                <p class="flex-1">{{ __('Data gagal dimuat, yang tampil adalah data terakhir. Periksa koneksi, lalu muat ulang.') }}</p>
                <x-button variant="secondary" onclick="location.reload()">{{ __('Muat ulang') }}</x-button>
            </div>
        </div>
        <script data-navigate-once>
            document.addEventListener('livewire:init', () => Livewire.interceptRequest(({ onFailure, onError, onSuccess }) => {
                const kirim = (nama) => window.dispatchEvent(new Event(nama));
                onFailure(() => kirim('muat-gagal'));
                onError(({ response, preventDefault }) => { if (response.status >= 500) { preventDefault(); kirim('muat-gagal'); } });
                onSuccess(() => kirim('muat-pulih'));
            }));
        </script>
    </body>
</html>
