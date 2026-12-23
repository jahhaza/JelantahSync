@php
    $admin = auth()->user()->isAdmin();
    $tabs = ['' => __('Semua')] + array_intersect_key(__('label.device'), array_flip(['red', 'yellow', 'green', 'offline']));
    $ikon = ['' => 'device', 'red' => 'alert', 'yellow' => 'clock', 'green' => 'check', 'offline' => 'offline'];
    $urut = ['', 'red', 'yellow', 'green', 'offline'];
    $difilter = $tab !== '' || $search !== '' || $swk !== '' || $source !== '' || $lifecycle !== '';
@endphp
<div>
<x-page :title="__('Mesin')" :subtitle="$total.' '.__('mesin, waktu dalam WIB')" fill>
    @if ($admin)
        <x-slot name="actions">
            <a href="{{ route('devices.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" />{{ __('Tambah mesin') }}</a>
        </x-slot>
    @endif

    <div role="group" aria-label="{{ __('Saring menurut kondisi') }}" class="-mx-4 flex shrink-0 gap-1 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        @foreach ($urut as $key)
            <button type="button" wire:click="$set('tab', '{{ $key }}')" aria-pressed="{{ $tab === $key ? 'true' : 'false' }}"
                    class="flex min-h-[44px] shrink-0 items-center gap-2 rounded-t-xl border border-b-0 px-4 text-sm transition-colors duration-200 focus-visible:-outline-offset-2 {{ $tab === $key ? 'border-slate-200 bg-white font-semibold text-navy-800' : 'border-transparent text-slate-600 hover:bg-slate-200/60 hover:text-slate-900' }}">
                <x-icon :name="$ikon[$key]" class="h-4 w-4" />{{ $tabs[$key] }}
                <span class="rounded-full px-2 text-xs font-semibold leading-5 {{ $tab === $key ? 'bg-navy-800 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $counts[$key] ?? 0 }}</span>
            </button>
        @endforeach
    </div>

    <div class="-mx-4 border-y border-slate-200 bg-white sm:mx-0 sm:rounded-xl sm:rounded-tl-none sm:border lg:flex lg:min-h-0 lg:flex-col lg:overflow-hidden">
        <div class="grid shrink-0 grid-cols-2 gap-2 border-b border-slate-200 p-3 lg:flex lg:items-center">
            <div class="relative col-span-2 lg:w-72">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" />
                <input type="search" wire:model.live.debounce.300ms="search" aria-label="{{ __('Cari kode mesin atau SWK') }}" placeholder="{{ __('Cari kode mesin atau SWK') }}" class="field w-full pl-9" />
            </div>
            <select wire:model.live="swk" aria-label="{{ __('SWK') }}" class="field col-span-2 lg:w-52">
                <option value="">{{ __('Semua SWK') }}</option>
                @foreach ($swks as $s)<option value="{{ $s->id }}">{{ $s->code }} {{ $s->name }}</option>@endforeach
            </select>
            <select wire:model.live="source" aria-label="{{ __('Sumber data') }}" class="field">
                <option value="">{{ __('Semua sumber') }}</option>
                @foreach (\App\Models\Device::SOURCES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
            </select>
            <select wire:model.live="lifecycle" aria-label="{{ __('Status operasional') }}" class="field">
                <option value="">{{ __('Semua status') }}</option>
                @foreach (__('label.lifecycle') as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
            </select>
            @if ($difilter)
                <button type="button" wire:click="resetFilters" class="btn col-span-2 text-navy-700 hover:bg-navy-50"><x-icon name="close" class="h-4 w-4" />{{ __('Hapus filter') }}</button>
            @endif
            <span wire:loading.delay wire:target="tab,search,swk,source,lifecycle,resetFilters,destroy" role="status" class="col-span-2 text-sm text-slate-600 lg:ml-auto">{{ __('Memuat data...') }}</span>
        </div>

        @if ($rows->isEmpty())
            <div class="px-6 py-16 text-center">
                <x-icon :name="$total ? 'search' : 'device'" class="mx-auto h-8 w-8 text-slate-500" />
                <p class="mt-3 font-semibold">{{ $total ? __('Tidak ada mesin yang cocok') : __('Belum ada data mesin.') }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ $total ? __('Ubah kata kunci atau hapus filter untuk melihat mesin lain.') : ($admin ? __('Tambahkan mesin pertama untuk mulai memantau isi tangki.') : __('Mesin pada SWK Anda akan muncul setelah didaftarkan admin DISKOP.')) }}</p>
                @if ($total)<button type="button" wire:click="resetFilters" class="btn-secondary mt-4">{{ __('Hapus filter') }}</button>@endif
            </div>
        @else
            <div class="lg:min-h-0 lg:flex-1 lg:overflow-auto" tabindex="0" role="region" aria-label="{{ __('Daftar Mesin') }}" wire:loading.delay.class="opacity-50" wire:target="tab,search,swk,source,lifecycle,resetFilters,destroy">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Kode') }}</th>
                            <th scope="col">{{ __('SWK') }}</th>
                            <th scope="col">{{ __('Kondisi') }}</th>
                            <th scope="col" class="num">{{ __('Isi') }}</th>
                            <th scope="col" class="num">{{ __('Volume') }}</th>
                            <th scope="col" class="num">{{ __('Sync terakhir') }}</th>
                            <th scope="col" class="num">{{ __('Prediksi penuh') }}</th>
                            <th scope="col">{{ __('Sumber dan protokol') }}</th>
                            <th scope="col">{{ __('Operasional') }}</th>
                            <th scope="col"><span class="sr-only">{{ __('Aksi') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            @php($d = $r['device'])
                            <tr wire:key="mesin-{{ $d->id }}">
                                <td class="cell-title whitespace-nowrap"><a href="{{ route('devices.show', $d->id) }}" wire:navigate class="link inline-flex min-h-[44px] items-center font-semibold lg:min-h-[36px]">{{ $d->code }}</a></td>
                                <td class="cell-title"><span class="-mt-4 block lg:mt-0 lg:max-w-[210px] lg:truncate" title="{{ $d->swk?->name }}">{{ $d->swk?->name ?? '-' }}</span></td>
                                <td data-label="{{ __('Kondisi') }}"><x-status :status="$r['condition']" /></td>
                                <td data-label="{{ __('Isi') }}" class="num font-semibold">{{ $r['pct'] }}</td>
                                <td data-label="{{ __('Volume') }}" class="num whitespace-nowrap">{{ $r['liter'] }}</td>
                                <td data-label="{{ __('Sync terakhir') }}" class="num whitespace-nowrap">{{ $r['sync'] }}</td>
                                <td data-label="{{ __('Prediksi penuh') }}" class="num whitespace-nowrap">{{ $r['penuh'] }}</td>
                                <td data-label="{{ __('Sumber dan protokol') }}" class="cell-wide whitespace-nowrap max-lg:order-2">@if ($d->source === 'simulator')<x-simulasi />@else{{ \App\Models\Device::SOURCES[$d->source] ?? $d->source }}@if ($r['simulasi']) <x-simulasi />@endif @endif <span class="text-xs text-slate-600">{{ $d->protocol }}</span></td>
                                <td data-label="{{ __('Operasional') }}" class="max-lg:order-1">{{ __('label.lifecycle')[$d->status] ?? $d->status }}</td>
                                <td class="cell-menu">
                                    <x-row-menu id="menu-mesin-{{ $d->id }}" :label="__('Aksi untuk').' '.$d->code">
                                        <a href="{{ route('devices.show', $d->id) }}" wire:navigate class="menu-item"><x-icon name="device" class="h-4 w-4" />{{ __('Lihat detail') }}</a>
                                        <a href="{{ route('devices.sync-log', $d->id) }}" wire:navigate class="menu-item"><x-icon name="history" class="h-4 w-4" />{{ __('Log Sync') }}</a>
                                        @if ($admin)
                                            <a href="{{ route('devices.edit', $d->id) }}" wire:navigate class="menu-item"><x-icon name="edit" class="h-4 w-4" />{{ __('Ubah') }}</a>
                                            <button type="button" wire:click="destroy({{ $d->id }})" wire:confirm="{{ __('Hapus mesin') }} {{ $d->code }}?" class="menu-item !text-red-700"><x-icon name="trash" class="h-4 w-4" />{{ __('Hapus') }}</button>
                                        @endif
                                    </x-row-menu>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-page>
</div>
