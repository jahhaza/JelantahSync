@php
    use App\Support\Format;

    $chain = collect($chain);
@endphp
<div>
<x-page :title="$batch->code" :subtitle="__('Batch pengangkutan')" :simulasi="$simulasi ? __('termasuk data simulasi') : null">
    <x-slot name="stats">
        <x-stats :label="__('Ringkasan batch')" :items="[
            [__('Volume'), Format::liter($batch->volume_l), true],
            [__('Pengangkutan'), $rows->total(), false],
        ]" />
    </x-slot>
    <x-slot name="actions">
        <x-button variant="secondary" :href="route('batches.index')" wire:navigate>{{ __('Semua batch') }}</x-button>
    </x-slot>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_360px]">
        <section data-masuk class="card">
            <div class="card-head">
                <div>
                    <h2>{{ __('Rantai Batch') }}</h2>
                    <p class="text-xs text-slate-600">{{ __('Asal minyak: mesin, setoran, dan pedagang penyetornya') }}</p>
                </div>
            </div>
            <ol aria-label="{{ __('Perjalanan minyak, dari pedagang sampai pembeli') }}" class="grid grid-cols-2 gap-2 p-4 sm:grid-cols-4">
                @foreach ([
                    ['users', __('Pedagang'), Format::angka($chain->pluck('vendor_codes')->flatten()->unique()->count())],
                    ['device', __('Mesin'), Format::angka($chain->unique('device_code')->count())],
                    ['truck', __('Pengangkutan'), Format::angka($chain->count())],
                    ['building', __('Pembeli'), $sale['offtaker'] ?? __('Belum dijual')],
                ] as [$ikon, $tahap, $isi])
                    <li class="flex items-center gap-3 rounded-lg bg-slate-100 px-3 py-2">
                        <x-icon :name="$ikon" class="h-5 w-5 text-navy-700" />
                        <span class="min-w-0"><span class="block text-xs text-slate-600">{{ $tahap }}</span><span class="block truncate font-semibold" title="{{ $isi }}">{{ $isi }}</span></span>
                        @unless ($loop->last)<x-icon name="next" class="ml-auto h-4 w-4 text-slate-500" />@endunless
                    </li>
                @endforeach
            </ol>
            @if ($tanpaAsal = $chain->where('deposits_count', 0)->count())
                <p class="-mt-2 px-4 pb-4 text-sm text-slate-600">{{ Format::angka($tanpaAsal) }} {{ __('pengangkutan tidak punya setoran tercatat, jadi pedagangnya tidak diketahui.') }}</p>
            @endif
            @if ($rows->isEmpty())
                <x-empty icon="truck" :title="__('Batch belum berisi pengangkutan.')">{{ __('Pengangkutan masuk ke batch saat batch dibuat.') }}</x-empty>
            @else
                <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Rantai Batch')">
                    @foreach ($rows as $r)
                        <tr wire:key="angkut-{{ $r['pickup_id'] }}">
                            <x-cell-title :title="$r['device_code']" :code="$r['swk_code']" />
                            <td class="num" data-label="{{ __('Diangkut') }}">{{ Format::waktu(\Illuminate\Support\Carbon::parse($r['drained_at'])) }}</td>
                            <td class="num" data-label="{{ __('Volume') }}">{{ Format::liter($r['volume_l']) }}</td>
                            <td class="num" data-label="{{ __('Setoran') }}">{{ $r['deposits_count'] }}</td>
                            <td class="cell-wide" data-label="{{ __('Pedagang') }}">{{ implode(', ', $r['vendor_codes']) ?: '-' }}</td>
                        </tr>
                    @endforeach
                </x-table>
                <x-pagination :page="$rows" />
            @endif
        </section>

        <section data-masuk class="card">
            <div class="card-head"><h2>{{ __('Penjualan Batch') }}</h2></div>
            @if ($sale)
                <x-data-list class="py-2" :items="[
                    __('Offtaker') => $sale['offtaker'],
                    __('Harga per liter') => Format::rupiah($sale['price_per_l']),
                    __('Total') => Format::rupiah($sale['total']),
                    __('Tanggal jual') => $sale['sold_at'],
                    __('No. dokumen') => $sale['doc_no'],
                ]" />
            @elseif ($canSell)
                <form wire:submit="sell" class="space-y-4 p-4">
                    @error('batch')<x-notice icon="alert" role="alert">{{ $message }}</x-notice>@enderror
                    <x-field name="offtakerId" :label="__('Offtaker')" wajib><x-select wire:model="offtakerId" :label="__('Offtaker')" :all="__('Pilih offtaker')" :options="collect($offtakers)->pluck('name', 'id')" /></x-field>
                    <x-field name="pricePerL" :label="__('Harga per liter (Rp)')" type="number" step="0.01" min="0" wajib />
                    <x-field name="soldAt" :label="__('Tanggal jual')" type="datetime-local" :hint="__('Kosongkan untuk memakai waktu sekarang.')" />
                    <x-field name="docNo" :label="__('No. dokumen')" />
                    <x-button type="submit" wire:loading.attr="disabled" class="w-full">{{ __('Jual Batch') }}</x-button>
                </form>
            @else
                <p class="p-4 text-sm text-slate-600">{{ __('Batch belum dijual.') }}</p>
            @endif
        </section>
    </div>
</x-page>
</div>
