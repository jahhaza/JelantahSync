{{-- Dipakai semua halaman galat bawaan Laravel (403, 404, 419, 500, dan lainnya). --}}
@php
    [$judul, $saran] = match ($exception->getStatusCode()) {
        403 => [__('Anda tidak punya akses ke halaman ini'), __('Halaman ini untuk peran lain. Hubungi admin DISKOP bila Anda membutuhkannya.')],
        404 => [__('Halaman tidak ditemukan'), __('Alamatnya salah, atau datanya sudah dihapus.')],
        419 => [__('Sesi Anda sudah habis'), __('Muat ulang halaman, lalu masuk lagi.')],
        422 => [__('Filter unduhan tidak bisa dibaca'), __('Kembali ke halaman sebelumnya, pilih ulang filternya, lalu unduh lagi.')],
        429 => [__('Terlalu banyak permintaan'), __('Tunggu sebentar, lalu coba lagi.')],
        503 => [__('Sistem sedang dalam pemeliharaan'), __('Coba lagi beberapa saat lagi.')],
        default => [__('Terjadi gangguan di server'), __('Coba muat ulang. Bila berulang, laporkan ke admin DISKOP.')],
    };
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $judul }} · JelantahSync</title>
        <link rel="icon" href="/logo/simbol.svg" type="image/svg+xml">
        @vite(['resources/css/app.css'])
    </head>
    <body>
        <main class="mx-auto flex min-h-screen max-w-md flex-col justify-center p-6">
            <img src="/logo/lengkap.svg" alt="JelantahSync" class="h-12 w-auto self-start">
            <h1 class="mt-8">{{ $judul }}</h1>
            <p class="mt-2 text-slate-600">{{ $saran }}</p>
            <div class="mt-6 flex flex-wrap items-center gap-4">
                <a href="{{ url('/dashboard') }}" class="btn-primary">{{ __('Buka dashboard') }}</a>
                <span class="text-xs text-slate-600">{{ __('Kode') }} {{ $exception->getStatusCode() }}</span>
            </div>
        </main>
    </body>
</html>
