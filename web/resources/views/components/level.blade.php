@props(['pct', 'liter', 'status'])
@php($warna = ['green' => 'bg-status-green', 'yellow' => 'bg-status-yellow', 'red' => 'bg-status-red'][$status] ?? 'bg-status-offline')
<span class="flex items-center gap-3">
    <span class="h-2 w-24 shrink-0 overflow-hidden rounded-full bg-slate-200" aria-hidden="true"><span class="block h-full rounded-full {{ $warna }}" style="width: {{ max(0, min(100, (float) $pct)) }}%"></span></span>
    <strong class="w-12 text-right font-semibold">{{ \App\Support\Format::persen($pct) }}</strong>
    <span class="w-14 whitespace-nowrap text-right text-slate-600">{{ $liter }}</span>
</span>
