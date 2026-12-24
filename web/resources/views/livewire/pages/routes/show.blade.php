@php
    use App\Support\Format;

    $all = collect($stops);
    $done = $all->where('status', 'picked_up')->count();
    $nextId = $all->firstWhere('status', 'planned')['id'] ?? null;
    $canConfirm = in_array(auth()->user()->role, ['admin', 'collector'], true);
    $simulasi = $all->where('simulasi', true)->count();
    $km = fn ($m) => $m ? Format::angka($m / 1000, 1).' km' : '-';
@endphp
<div>
<x-page :title="__('Rencana Angkut')" :subtitle="$route->date?->translatedFormat('l, j F Y')" :simulasi="$simulasi ? $simulasi.' '.__('dari').' '.$all->count().' '.__('titik') : null">
    <x-slot name="stats">
        <x-stats :label="__('Ringkasan rute')" :items="[
            [__('Diangkut'), $done.'/'.$all->count(), true],
            [__('Muatan'), Format::liter($all->sum('load_l'), 0), false],
            [__('Jarak rute'), $km($route->total_distance_m), false],
        ]" />
    </x-slot>
    <x-slot name="actions">
        {{-- Di HP collector sudah punya tombol Rencana Angkut di menu bawah. --}}
        <x-button variant="secondary" :href="route('routes.index')" wire:navigate class="{{ $isCollector ? 'max-xl:hidden' : '' }}">{{ __('Semua rencana') }}</x-button>
    </x-slot>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,720px)_minmax(240px,320px)]">
        <div class="flex flex-col gap-3">
            <div role="status" class="empty:-mb-3">@if ($message)<x-notice>{{ $message }}</x-notice>@endif</div>
            <x-perjalanan :liter="$all->where('status', 'planned')->sum('load_l')" />
            @foreach ($route->warnings ?? [] as $w)
                <x-notice icon="alert"><strong class="font-semibold">{{ __('Catatan') }}:</strong> {{ $w }}</x-notice>
            @endforeach
            @if ($all->isNotEmpty() && ! $nextId)
                <x-notice class="font-semibold">{{ __('Semua titik sudah selesai.') }}</x-notice>
            @endif

            <ol class="space-y-3">
                @forelse ($stops as $s)
                    @php($isNext = $s['id'] === $nextId)
                    @php($picked = $s['status'] === 'picked_up')
                    <li wire:key="titik-{{ $s['id'] }}-{{ $s['status'] }}-{{ $isNext ? 1 : 0 }}" class="card {{ $isNext ? '!border-2 !border-navy-800' : '' }}">
                        <details @if ($isNext) open @endif class="group">
                            <summary class="flex min-h-[64px] list-none items-center gap-3 px-4 py-3 lg:min-h-[48px] lg:py-2 [&::-webkit-details-marker]:hidden">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold {{ $picked ? 'bg-slate-200 text-slate-700' : ($isNext ? 'bg-navy-800 text-white' : 'border border-navy-800 text-navy-800') }}">
                                    @if ($picked)<x-icon name="check" class="h-4 w-4" /><span class="sr-only">{{ $s['sequence'] }}</span>@else{{ $s['sequence'] }}@endif
                                </span>
                                <span class="min-w-0 flex-1 lg:flex lg:flex-wrap lg:items-baseline lg:gap-x-4">
                                    @if ($isNext)<span class="block text-xs text-navy-700 lg:basis-full">{{ __('Titik berikutnya') }}</span>@endif
                                    <span class="block font-semibold leading-snug">{{ $s['swk_name'] ?? $s['device_code'] }}</span>
                                    <span class="block text-sm text-slate-600 lg:ml-auto">{{ $picked ? __('label.stop.picked_up') : __('Muatan').' '.Format::liter($s['load_l']).', '.__('isi').' '.Format::persen($s['predicted_level_pct']) }}</span>
                                </span>
                                <x-icon name="next" class="h-5 w-5 text-slate-500 transition-transform group-open:rotate-90" />
                            </summary>
                            <div class="space-y-2 px-4 pb-4">
                                <p class="text-sm text-slate-600">{{ __('Mesin') }} {{ $s['device_code'] }}, {{ __('lokasi') }} {{ $s['swk_code'] }}. @if ($picked){{ __('Muatan') }} {{ Format::liter($s['load_l']) }}. @endif</p>
                                @if ($s['lat'] !== null && $s['lng'] !== null)
                                    <x-button :variant="$picked ? 'secondary' : 'primary'" href="https://www.google.com/maps/dir/?api=1&destination={{ $s['lat'] }},{{ $s['lng'] }}" target="_blank" rel="noopener" class="min-h-[52px] w-full">
                                        <x-icon name="navigate" />{{ __('Navigasi ke Google Maps') }}
                                    </x-button>
                                @endif
                                @if ($s['status'] === 'planned' && $canConfirm)
                                    <x-button variant="secondary" wire:click="confirmManual({{ $s['id'] }})" wire:loading.attr="disabled" data-yakin="{{ __('Catat pengambilan manual?') }}" data-yakin-isi="{{ $s['swk_name'] ?? $s['device_code'] }}, {{ Format::liter($s['load_l']) }}. {{ __('Catatan ini akan ditinjau admin sebagai anomali rendah.') }}" data-yakin-tombol="{{ __('Catat pengambilan') }}" class="min-h-[52px] w-full">
                                        <x-icon name="check" /><span wire:loading.remove wire:target="confirmManual({{ $s['id'] }})">{{ __('Konfirmasi pengambilan manual') }}</span><span wire:loading wire:target="confirmManual({{ $s['id'] }})">{{ __('Menyimpan...') }}</span>
                                    </x-button>
                                @endif
                                @unless ($isCollector)
                                    <a href="{{ route('devices.show', $s['device_id']) }}" wire:navigate class="link flex min-h-[44px] items-center justify-center text-sm">{{ __('Detail mesin') }}</a>
                                @endunless
                            </div>
                        </details>
                    </li>
                @empty
                    <li class="card"><x-empty icon="truck" :title="__('Tidak ada titik pada rencana ini.')">{{ __('Buat rencana baru setelah ada mesin yang perlu diangkut.') }}</x-empty></li>
                @endforelse
            </ol>
        </div>

        <aside class="card lg:sticky lg:top-4" aria-label="{{ __('Keterangan rute') }}">
            <div class="px-4 pt-4"><x-progress :value="$done" :max="$all->count()" class="text-navy-800" /></div>
            <x-data-list class="py-2" :items="[
                __('Rencana') => '#'.$route->id,
                __('Jarak tanpa optimasi') => $km($route->baseline_distance_m),
                __('Hemat jarak') => Format::persen((float) $route->saving_pct, 1),
                __('Dasar hitungan') => __('label.matrix.'.$route->matrix_source),
            ]" />
            @if ($canConfirm && $nextId)
                <p class="border-t border-slate-200 px-4 py-3 text-sm text-slate-600">{{ __('Mesin mencatat pengambilan secara otomatis. Konfirmasi manual hanya cadangan dan akan ditinjau admin sebagai anomali rendah.') }}</p>
            @endif
        </aside>
    </div>
</x-page>
</div>
