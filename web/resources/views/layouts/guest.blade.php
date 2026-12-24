<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#183262">

        <title>{{ isset($title) ? $title.' · ' : '' }}JelantahSync</title>

        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/logo/simbol.svg" type="image/svg+xml">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=public-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        {{-- Animasi pembuka hanya saat halaman dimuat penuh, tidak terulang saat pindah halaman lewat Livewire. --}}
        <script data-navigate-once>
            document.documentElement.toggleAttribute('data-buka', true);
            document.addEventListener('livewire:navigating', () => document.documentElement.removeAttribute('data-buka'), { once: true });
        </script>
    </head>
    <body class="bg-white lg:bg-slate-100 lg:p-6">
        <div class="flex min-h-screen flex-col lg:grid lg:min-h-[calc(100vh-48px)] lg:grid-cols-2 lg:overflow-hidden lg:rounded-[40px] lg:bg-white lg:shadow-panel">
            <header class="flex flex-col items-center justify-center rounded-b-[40px] bg-navy-800 px-6 py-12 lg:-mr-10 lg:items-stretch lg:justify-start lg:overflow-hidden lg:rounded-none lg:p-0">
                <div class="lg:shrink-0 lg:px-12 lg:pt-12 xl:px-16 lg:[@media(max-height:720px)]:!pt-8">
                    <a href="/" class="block w-fit rounded-lg focus-visible:outline-white"><x-application-logo id="tamu" versi="lengkap-gelap" class="h-14 w-auto overflow-visible lg:h-12" /></a>
                    <p class="judul-besar logo-tulisan mt-10 hidden max-w-[9em] !leading-[1.05] !text-white lg:block xl:text-6xl lg:[@media(max-height:720px)]:!mt-6 lg:[@media(max-height:720px)]:!text-5xl">{{ __('Lacak jelantah, dari mesin sampai pembeli.') }}</p>
                </div>
                {{-- Tidak menambah tinggi halaman: di layar pendek yang terpotong hanya dasar minyaknya. --}}
                <div class="relative mt-8 hidden min-h-[240px] lg:[@media(max-height:720px)]:!mt-4 flex-1 lg:block"><div class="absolute inset-0 flex flex-col"><x-jejak class="-mb-px mt-auto" /></div></div>
            </header>
            <main class="tamu relative flex flex-1 flex-col items-center px-6 py-8 lg:justify-center lg:rounded-l-[40px] lg:bg-white lg:px-12">{{ $slot }}</main>
        </div>
        <x-galat-muat>{{ __('Gagal terhubung ke server atau halaman sudah kedaluwarsa. Periksa koneksi, lalu muat ulang.') }}</x-galat-muat>
    </body>
</html>
