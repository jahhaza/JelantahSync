@props(['pct', 'status'])
{{-- Tangki 40 satuan tinggi; garis putus-putus = ambang penuh. Angkanya selalu ditulis di sebelahnya. --}}
@php
$isi = max(0, min(100, (float) $pct)) * 0.4;
$warna = ['green' => 'text-status-green', 'yellow' => 'text-status-yellow', 'red' => 'text-status-red'][$status] ?? 'text-status-offline';
$ambang = 46 - (int) config('jelantahsync.thresholds.yellow_max') * 0.4;
@endphp
<svg viewBox="0 0 30 50" fill="none" aria-hidden="true" {{ $attributes->class(['shrink-0', $warna]) }}>
    <rect x="10" y="1" width="10" height="5" rx="1.5" class="fill-slate-300"/>
    <rect x="2" y="5" width="26" height="42" rx="5" class="fill-slate-100 stroke-slate-300" stroke-width="1.5"/>
    <rect x="4" y="{{ 46 - $isi }}" width="22" height="{{ $isi }}" rx="3" fill="currentColor"/>
    <path d="M4 {{ $ambang }}h22" class="stroke-slate-500" stroke-dasharray="2 2"/>
</svg>
