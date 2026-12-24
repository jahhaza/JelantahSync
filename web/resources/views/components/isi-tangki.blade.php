@props(['pct', 'liter' => null])
{{--
    Isi tangki: gambar tangki, persen, dan liter. Tinggi isinya = persen asli, warnanya dari ambang di config/jelantahsync.php.
    Isi naik sekali saat muncul; permukaannya bergelombang hanya saat baris atau tangkinya disorot (app.css, .tangki).
--}}
@php
    $tinggi = max(0, min(100, (float) $pct));
    $warna = ['green' => 'text-status-green', 'yellow' => 'text-status-yellow', 'red' => 'text-status-red'][\App\Support\Format::warnaIsi($pct)];
@endphp
<span {{ $attributes->class(['flex items-center gap-3']) }}>
    <span class="tangki {{ $warna }}" aria-hidden="true">
        @if ($tinggi > 0)
            <span class="tangki-isi" style="--isi: {{ $tinggi }}%"><svg class="tangki-ombak" viewBox="0 0 48 3" preserveAspectRatio="none"><path fill="currentColor" d="M0 1.5q6-3 12 0t12 0t12 0t12 0V3H0Z"/></svg></span>
        @endif
    </span>
    <strong class="w-10 text-right font-semibold">{{ \App\Support\Format::persen($pct) }}</strong>
    @if ($liter !== null)<span class="w-14 whitespace-nowrap text-right text-slate-600">{{ $liter }}</span>@endif
</span>
