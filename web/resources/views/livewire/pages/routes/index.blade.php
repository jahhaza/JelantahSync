@php($today = now(config('jelantahsync.timezone.display'))->toDateString())
<div>
<x-page :title="__('Rencana Angkut')" :subtitle="auth()->user()->role === 'collector' ? __('Rencana hari ini dan yang pernah Anda angkut') : __('Urutan pengambilan harian untuk collector')">
    @if (auth()->user()->isAdmin())
        <x-slot name="actions">
            <button type="button" wire:click="create" wire:loading.attr="disabled" class="btn-primary">
                <x-icon name="plus" /><span wire:loading.remove wire:target="create">{{ __('Buat Rencana') }}</span><span wire:loading wire:target="create">{{ __('Menghitung rute...') }}</span>
            </button>
        </x-slot>
    @endif

    @if (empty($routes))
        <div class="card p-8 text-center">
            <x-icon name="truck" class="mx-auto h-10 w-10 text-slate-500" />
            <p class="mt-3 font-semibold">{{ __('Belum ada rencana angkut.') }}</p>
            <p class="mt-1 text-sm text-slate-600">{{ auth()->user()->isAdmin() ? __('Tekan Buat Rencana untuk menyusun rute dari mesin yang perlu diangkut.') : __('Rencana dibuat oleh admin DISKOP dan akan muncul di sini.') }}</p>
        </div>
    @else
        <ul class="space-y-3">
            @foreach ($routes as $r)
                <li wire:key="rute-{{ $r['id'] }}" class="card {{ $r['date'] === $today ? 'border-l-4 border-l-navy-800' : '' }} grid gap-4 p-4 sm:grid-cols-[minmax(200px,1fr)_2fr_auto] sm:items-center">
                    <div>
                        <p class="font-semibold">{{ \Illuminate\Support\Carbon::parse($r['date'])->translatedFormat('l, j F Y') }}</p>
                        <p class="text-sm text-slate-600">{{ $r['date'] === $today ? __('Hari ini').' · ' : '' }}{{ __('Rencana') }} #{{ $r['id'] }}</p>
                    </div>
                    <dl class="grid grid-cols-3 gap-3 text-sm">
                        <div><dt class="text-slate-600">{{ __('Diangkut') }}</dt><dd class="font-mono font-semibold">{{ $r['picked_count'] }}/{{ $r['stops_count'] }}</dd></div>
                        <div><dt class="text-slate-600">{{ __('Jarak') }}</dt><dd class="font-mono font-semibold">{{ $r['total_distance_m'] ? number_format($r['total_distance_m'] / 1000, 1, ',', '.').' km' : '-' }}</dd></div>
                        <div><dt class="text-slate-600">{{ __('Hemat') }}</dt><dd class="font-mono font-semibold">{{ number_format((float) $r['saving_pct'], 1, ',', '.') }}%</dd></div>
                    </dl>
                    <a href="{{ route('routes.show', $r['id']) }}" wire:navigate class="{{ $r['date'] === $today ? 'btn-primary' : 'btn-secondary' }}">{{ __('Lihat detail') }}<x-icon name="next" /></a>
                    @if ($r['warnings'])
                        <p class="text-sm text-slate-700 sm:col-span-3">{{ __('Catatan') }}: {{ implode(' ', $r['warnings']) }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-page>
</div>
