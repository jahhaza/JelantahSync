@php
    $all = collect($stops);
    $done = $all->where('status', 'picked_up')->count();
    $nextId = $all->firstWhere('status', 'planned')['id'] ?? null;
    $canConfirm = in_array(auth()->user()->role, ['admin', 'collector'], true);
@endphp
<div>
<x-page :title="__('Rencana Angkut')" :subtitle="$route->date?->translatedFormat('l, j F Y')">
    <x-slot name="actions">
        @if ($all->contains('simulasi', true))
            <x-simulasi />
        @endif
        <a href="{{ route('routes.index') }}" wire:navigate class="btn-secondary">{{ __('Semua rencana') }}</a>
    </x-slot>

    <div class="grid items-start gap-4 lg:grid-cols-[320px_minmax(0,720px)]">
        <section class="card overflow-hidden lg:sticky lg:top-5" aria-label="{{ __('Ringkasan rute') }}">
            <div class="bg-navy-900 p-4 text-white">
                <p class="flex items-baseline justify-between gap-2"><span class="text-sm text-navy-100">{{ __('Titik sudah diangkut') }}</span><span class="font-mono text-2xl font-semibold">{{ $done }} / {{ $all->count() }}</span></p>
                <x-progress :value="$done" :max="$all->count()" class="mt-2" />
            </div>
            <dl class="grid grid-cols-3 divide-x divide-slate-200 lg:grid-cols-1 lg:divide-x-0 lg:divide-y">
                @foreach ([
                    [__('Muatan'), number_format($all->sum('load_l'), 0, ',', '.').' L'],
                    [__('Jarak'), $route->total_distance_m ? number_format($route->total_distance_m / 1000, 1, ',', '.').' km' : '-'],
                    [__('Hemat'), number_format((float) $route->saving_pct, 1, ',', '.').'%'],
                ] as [$term, $value])
                    <div class="px-4 py-3 lg:flex lg:items-baseline lg:justify-between"><dt class="text-sm text-slate-600">{{ $term }}</dt><dd class="font-mono font-semibold">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <p class="border-t border-slate-200 px-4 py-3 text-sm text-slate-600">
                {{ __('Tanpa optimasi') }} {{ $route->baseline_distance_m ? number_format($route->baseline_distance_m / 1000, 1, ',', '.').' km' : '-' }}. {{ __('Dihitung dari') }} {{ __('label.matrix.'.$route->matrix_source) }}.
            </p>
            @foreach ($route->warnings ?? [] as $w)
                <p class="border-t border-slate-200 px-4 py-3 text-sm"><strong>{{ __('Catatan') }}:</strong> {{ $w }}</p>
            @endforeach
        </section>

        <div>
            <div role="status">
                @if ($message)
                    <p class="mb-3 flex gap-2 rounded-lg border border-navy-300 bg-navy-50 p-3 text-sm text-navy-900"><x-icon name="check" />{{ $message }}</p>
                @endif
            </div>
            @if ($all->isNotEmpty() && ! $nextId)
                <p class="mb-3 flex gap-2 rounded-lg border border-navy-300 bg-navy-50 p-3 font-semibold text-navy-900"><x-icon name="check" />{{ __('Semua titik sudah selesai.') }}</p>
            @endif

            <ol class="space-y-3">
                @forelse ($stops as $s)
                    @php($isNext = $s['id'] === $nextId)
                    @php($picked = $s['status'] === 'picked_up')
                    <li wire:key="titik-{{ $s['id'] }}-{{ $s['status'] }}-{{ $isNext ? 1 : 0 }}" class="card {{ $isNext ? '!border-2 !border-navy-800' : '' }}">
                        <details @if ($isNext) open @endif class="group">
                            <summary class="flex min-h-[64px] list-none items-center gap-3 p-4 [&::-webkit-details-marker]:hidden">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full font-mono font-semibold {{ $picked ? 'bg-slate-200 text-slate-700' : ($isNext ? 'bg-navy-800 text-white' : 'border-2 border-navy-800 text-navy-800') }}">
                                    @if ($picked)<x-icon name="check" /><span class="sr-only">{{ $s['sequence'] }}</span>@else{{ $s['sequence'] }}@endif
                                </span>
                                <span class="min-w-0 flex-1">
                                    @if ($isNext)<span class="block text-xs font-semibold text-navy-700">{{ __('Titik berikutnya') }}</span>@endif
                                    <span class="block font-semibold leading-snug">{{ $s['swk_name'] ?? $s['device_code'] }}</span>
                                    <span class="block text-sm text-slate-600">{{ $picked ? __('label.stop.picked_up') : number_format((float) $s['load_l'], 1, ',', '.').' L · '.__('level').' '.number_format((float) $s['predicted_level_pct'], 0).'%' }}</span>
                                </span>
                                <x-icon name="next" class="h-5 w-5 text-slate-500 transition-transform duration-200 group-open:rotate-90" />
                            </summary>
                            <div class="space-y-2 px-4 pb-4">
                                <p class="text-sm text-slate-600">
                                    <span class="font-mono">{{ $s['device_code'] }} · {{ $s['swk_code'] }}</span><br>
                                    {{ __('Prediksi level') }} {{ number_format((float) $s['predicted_level_pct'], 0) }}%, {{ __('muatan') }} {{ number_format((float) $s['load_l'], 1, ',', '.') }} L. {{ __('label.stop.'.$s['status']) }}.
                                </p>
                                @if ($s['lat'] !== null && $s['lng'] !== null)
                                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $s['lat'] }},{{ $s['lng'] }}" target="_blank" rel="noopener" class="{{ $picked ? 'btn-secondary' : 'btn-primary' }} min-h-[52px] w-full text-base">
                                        <x-icon name="navigate" />{{ __('Navigasi ke Google Maps') }}
                                    </a>
                                @endif
                                @if ($s['status'] === 'planned' && $canConfirm)
                                    <button type="button" wire:click="confirmManual({{ $s['id'] }})" wire:loading.attr="disabled" wire:confirm="{{ __('Catat pengambilan manual untuk') }} {{ $s['swk_name'] ?? $s['device_code'] }}?" class="btn-secondary min-h-[52px] w-full text-base">
                                        <x-icon name="check" /><span wire:loading.remove wire:target="confirmManual({{ $s['id'] }})">{{ __('Konfirmasi Pengambilan Manual') }}</span><span wire:loading wire:target="confirmManual({{ $s['id'] }})">{{ __('Menyimpan...') }}</span>
                                    </button>
                                @endif
                                @unless ($isCollector)
                                    <a href="{{ route('devices.show', $s['device_id']) }}" wire:navigate class="link flex min-h-[44px] items-center justify-center text-sm">{{ __('Detail Mesin') }}</a>
                                @endunless
                            </div>
                        </details>
                    </li>
                @empty
                    <li class="card p-6 text-center text-sm text-slate-600">{{ __('Tidak ada titik pada rencana ini.') }}</li>
                @endforelse
            </ol>
            @if ($canConfirm && $nextId)
                <p class="mt-4 text-sm text-slate-600">{{ __('Mesin mencatat pengambilan secara otomatis. Konfirmasi manual hanya cadangan dan akan ditinjau admin sebagai anomali rendah.') }}</p>
            @endif
        </div>
    </div>
</x-page>
</div>
