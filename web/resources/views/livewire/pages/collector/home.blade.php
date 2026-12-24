@php
    use App\Support\Format;

    $stops = $route?->stops ?? collect();
    $planned = $stops->where('status', 'planned');
    $done = $stops->where('status', 'picked_up')->count();
    $next = $planned->first();
    $simulasi = $stops->filter(fn ($stop) => in_array($stop->device?->source, ['simulator', 'wokwi'], true))->count();
@endphp
<div wire:poll.30s>
<x-page :title="__('Rencana Angkut Hari Ini')" :subtitle="now(config('jelantahsync.timezone.display'))->translatedFormat('l, j F Y')" :simulasi="$simulasi ? $simulasi.' '.__('dari').' '.$stops->count().' '.__('titik') : null">
    @if ($stops->isNotEmpty())
        <x-slot name="stats">
            <x-stats :label="__('Ringkasan rencana hari ini')" :items="[
                [__('Diangkut'), $done.'/'.$stops->count(), true],
                [__('Sisa muatan'), Format::liter($planned->sum('load_l'), 0), false],
                [__('Jarak rute'), $route->total_distance_m ? Format::angka($route->total_distance_m / 1000, 1).' km' : '-', false],
            ]" />
        </x-slot>
    @endif

    <div class="mx-auto max-w-xl lg:mx-0">
        @if ($stops->isEmpty())
            <div class="card">
                <x-empty icon="truck" :title="__('Belum ada rencana angkut untuk hari ini')">
                    <p>{{ __('Rencana dibuat oleh admin DISKOP dan akan muncul di sini.') }}</p>
                    <x-button variant="secondary" :href="route('routes.index')" wire:navigate class="mt-4">{{ __('Buka Rencana Angkut') }}</x-button>
                </x-empty>
            </div>
        @else
            <div data-masuk class="card card-angkat p-4">
                <x-progress :value="$done" :max="$stops->count()" class="text-navy-800" />
                @if ($next)
                    <p class="mt-4 text-xs text-slate-600">{{ __('Titik berikutnya') }}</p>
                    <div class="mt-1 flex items-center gap-3">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-navy-800 font-display text-lg font-bold text-white">{{ $next->sequence }}</span>
                        <div class="min-w-0">
                            <p class="text-base font-semibold">{{ $next->device?->swk?->name ?? $next->device?->code }}</p>
                            <p class="text-sm text-slate-600">{{ __('Muatan') }} {{ Format::liter($next->load_l) }}, {{ __('isi') }} {{ Format::persen($next->predicted_level_pct) }}</p>
                        </div>
                    </div>
                @else
                    <p class="mt-4 flex items-center gap-2 font-semibold"><x-icon name="check" />{{ __('Semua titik hari ini sudah selesai.') }}</p>
                @endif
                <x-perjalanan :liter="$planned->sum('load_l')" class="mt-4" />
                <x-button :href="route('routes.show', $route->id)" wire:navigate class="mt-4 min-h-[52px] w-full">{{ __('Buka Rencana Angkut') }}<x-icon name="next" /></x-button>
            </div>
        @endif
    </div>
</x-page>
</div>
