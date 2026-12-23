@props(['pct', 'status'])
{{-- Tangki kecil, tinggi isi = persen. Hiasan: persennya selalu ditulis di baris yang sama. --}}
@php($warna = ['green' => 'bg-status-green', 'yellow' => 'bg-status-yellow', 'red' => 'bg-status-red'][$status] ?? 'bg-status-offline')
<span class="relative h-8 w-5 shrink-0 overflow-hidden rounded border border-slate-400 bg-white" aria-hidden="true"><span class="absolute inset-x-0 bottom-0 {{ $warna }}" style="height: {{ max(0, min(100, (float) $pct)) }}%"></span></span>
