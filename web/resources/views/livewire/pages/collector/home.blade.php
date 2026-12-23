@php
    $stops = $route?->stops ?? collect();
    $done = $stops->where('status', 'picked_up')->count();
    $next = $stops->firstWhere('status', 'planned');
@endphp
<div wire:poll.30s>
<x-page :title="__('Rencana Angkut Hari Ini')" :subtitle="now(config('jelantahsync.timezone.display'))->translatedFormat('l, j F Y')">
    @if ($stops->contains(fn ($stop) => in_array($stop->device?->source, ['simulator', 'wokwi'], true)))
        <x-slot name="actions"><x-simulasi /></x-slot>
    @endif

    <div class="mx-auto max-w-xl lg:mx-0">
        @if ($stops->isEmpty())
            <div class="card p-6 text-center">
                <x-icon name="truck" class="mx-auto h-10 w-10 text-slate-500" />
                <p class="mt-3 font-semibold">{{ __('Belum ada rencana angkut untuk hari ini') }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ __('Rencana dibuat oleh admin DISKOP dan akan muncul di sini.') }}</p>
                <a href="{{ route('routes.index') }}" wire:navigate class="btn-primary mt-5 w-full">{{ __('Buka Rencana Angkut') }}</a>
            </div>
        @else
            <div class="card overflow-hidden">
                <div class="bg-navy-900 p-5 text-white">
                    <p class="font-mono text-4xl font-semibold">{{ $done }}<span class="text-xl text-navy-200"> / {{ $stops->count() }}</span></p>
                    <p class="mt-1 text-sm text-navy-100">{{ __('titik sudah diangkut') }}</p>
                    <x-progress :value="$done" :max="$stops->count()" class="mt-3" />
                </div>
                <dl class="grid grid-cols-2 divide-x divide-slate-200 border-b border-slate-200">
                    <div class="p-4"><dt class="text-sm text-slate-600">{{ __('Sisa muatan') }}</dt><dd class="font-mono text-xl font-semibold">{{ number_format($stops->where('status', 'planned')->sum('load_l'), 0, ',', '.') }} L</dd></div>
                    <div class="p-4"><dt class="text-sm text-slate-600">{{ __('Jarak rute') }}</dt><dd class="font-mono text-xl font-semibold">{{ $route->total_distance_m ? number_format($route->total_distance_m / 1000, 1, ',', '.').' km' : '-' }}</dd></div>
                </dl>
                <div class="p-4">
                    @if ($next)
                        <p class="text-sm text-slate-600">{{ __('Titik berikutnya') }}</p>
                        <p class="font-semibold">{{ $next->sequence }}. {{ $next->device?->swk?->name ?? $next->device?->code }}</p>
                    @else
                        <p class="flex items-center gap-2 font-semibold"><x-icon name="check" />{{ __('Semua titik hari ini sudah selesai.') }}</p>
                    @endif
                    <a href="{{ route('routes.show', $route->id) }}" wire:navigate class="btn-primary mt-4 min-h-[52px] w-full text-base">{{ __('Buka Rencana Angkut') }}<x-icon name="next" /></a>
                </div>
            </div>
        @endif
    </div>
</x-page>
</div>
