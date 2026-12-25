@props(['label', 'bagian', 'dari', 'rincian'])
{{-- Cincin persentase bagian/dari, angka aslinya di bawah. Tanpa penyebut tidak ada persentase, jadi ditulis "-". --}}
@php
    $pct = $dari > 0 ? $bagian / $dari * 100 : null;
    $keliling = 2 * M_PI * 42;
@endphp
<div {{ $attributes->class('flex min-w-0 flex-col items-center text-center') }}>
    <div class="relative h-24 w-24">
        <svg viewBox="0 0 96 96" fill="none" stroke-width="8" class="h-full w-full -rotate-90" aria-hidden="true">
            <circle cx="48" cy="48" r="42" class="stroke-navy-100" />
            @if ($pct > 0)<circle cx="48" cy="48" r="42" class="stroke-navy-600" stroke-dasharray="{{ round($pct / 100 * $keliling, 2) }} {{ round($keliling, 2) }}" />@endif
        </svg>
        <strong class="absolute inset-0 flex items-center justify-center font-display text-lg font-bold text-navy-950">{{ \App\Support\Format::persen($pct, $pct > 0 && $pct < 100 ? 1 : 0) }}</strong>
    </div>
    <p class="mt-2 text-sm text-slate-900">{{ $label }}</p>
    <p class="text-xs text-slate-600">{{ $rincian }}</p>
</div>
