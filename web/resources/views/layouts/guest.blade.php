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
    <body class="lg:p-6">
        <div class="flex min-h-screen flex-col bg-white lg:min-h-[calc(100vh-48px)] lg:rounded-2xl lg:border lg:border-slate-200 lg:shadow-kartu">
            <header class="flex h-16 items-center border-b border-slate-200 px-6 lg:h-20 lg:px-12">
                <a href="/" class="flex min-h-[44px] items-center gap-3 font-bold text-navy-950"><x-application-logo class="h-8 w-8" />JelantahSync</a>
            </header>
            <div class="grid flex-1 lg:grid-cols-[2fr_3fr]">
                <div class="hidden items-center justify-center border-r border-slate-200 bg-slate-50 lg:flex" aria-hidden="true">
                    {{-- Tangki mesin dengan batas status FR-30. --}}
                    <svg viewBox="0 0 320 420" class="h-auto w-[min(72%,360px)] text-xs" fill="none">
                        <defs><clipPath id="badan-tangki"><rect x="40" y="96" width="168" height="288" rx="28" /></clipPath></defs>
                        <path d="M124 12c12 15 22 27 22 40a22 22 0 0 1-44 0c0-13 10-25 22-40Z" fill="#274E93" />
                        <g clip-path="url(#badan-tangki)"><rect x="40" y="96" width="168" height="288" fill="#fff" /><rect x="40" y="197" width="168" height="187" fill="#183262" /><rect x="40" y="197" width="168" height="8" fill="#274E93" /></g>
                        <rect x="40" y="96" width="168" height="288" rx="28" stroke="#183262" stroke-width="4" />
                        <path d="M70 384v24M178 384v24" stroke="#183262" stroke-width="4" stroke-linecap="round" />
                        <path d="M208 153.6h20M208 240h20" stroke="#64748B" stroke-width="2" />
                        <g fill="#334155" font-size="14"><text x="236" y="151" font-weight="700">80%</text><text x="236" y="168">Penuh</text><text x="236" y="237" font-weight="700">50%</text><text x="236" y="254">Waspada</text></g>
                    </svg>
                </div>
                <main class="flex flex-col px-6 py-12 lg:justify-center lg:px-16 xl:px-24">{{ $slot }}</main>
            </div>
        </div>
    </body>
</html>
