@php
    use App\Support\Format;

    $t = $report['totals'];
    $perSwk = $tab === '';
@endphp
<div data-gulir>
<x-page :title="__('Laporan Bulanan')" :simulasi="$simulasi ? __('termasuk data simulasi') : null">
    <x-slot name="stats">
        <x-stats :label="__('Ringkasan bulan ini')" :items="[
            [__('Liter terkumpul'), Format::liter($t['volume_l']), true],
            [__('Liter terjual'), Format::liter($t['sold_l']), false],
            [__('Setoran ditolak'), $t['rejected_deposits'], false],
            [__('Estimasi nilai'), Format::rupiah($t['estimated_value']), false],
        ]" />
    </x-slot>

    <div data-masuk class="mb-4">
        <x-filters :placeholder="$perSwk ? __('Cari kode atau nama SWK') : __('Cari kode pedagang atau SWK')" :active="$search !== ''">
            <x-slot name="aksi">
                <x-button variant="secondary" :href="route('exports', ['dataset' => 'monthly-report', 'month' => $month])"><x-icon name="download" class="h-4 w-4" /><span class="max-sm:sr-only">{{ __('Unduh CSV') }}</span></x-button>
            </x-slot>
            <x-filter model="month" :label="__('Bulan')" :options="$months" />
            <x-filter model="tab" :label="__('Rincian')" :options="$rincian" />
            @error('month')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
            @if ($t['sold_l'] == 0)<p class="text-xs text-slate-600">{{ __('Belum ada penjualan') }}</p>@endif
        </x-filters>
    </div>

    <div data-masuk class="card">
        @if ($rows->isEmpty())
            <x-empty icon="report" :title="$search === '' ? __('Belum ada data bulan ini.') : __('Tidak ada baris yang cocok')">{{ $search === '' ? __('Pilih bulan lain, atau tunggu setoran pertama.') : __('Ubah kata kunci atau hapus filter.') }}</x-empty>
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="$perSwk ? __('Laporan per SWK') : __('Laporan per pedagang')">
                @foreach ($rows as $r)
                    @php($u = $r['urut'])
                    <tr data-muncul class="baris" wire:key="laporan-{{ $tab }}-{{ $r['kode'] }}">
                        <x-cell-title :title="$perSwk ? $r['nama'] : $r['kode']" />
                        <td data-label="{{ __('Kode SWK') }}">{{ $r['swk'] }}</td>
                        <td class="num font-semibold" data-label="{{ __('Terkumpul') }}">{{ Format::liter($u['liter']) }}</td>
                        @if ($perSwk)
                            <td class="num" data-label="{{ __('Pedagang aktif') }}">{{ $u['pedagang'] }}</td>
                            <td class="num" data-label="{{ __('Setoran ditolak') }}">{{ $u['ditolak'] }}</td>
                            <td class="num" data-label="{{ __('Terjual') }}">{{ Format::liter($u['terjual']) }}</td>
                            <td class="num" data-label="{{ __('Estimasi nilai') }}">{{ Format::rupiah($u['nilai']) }}</td>
                        @else
                            <td class="num" data-label="{{ __('Poin') }}">{{ Format::angka($u['poin']) }}</td>
                            <td class="num" data-label="{{ __('Setoran ditolak') }}">{{ $u['ditolak'] }}</td>
                        @endif
                    </tr>
                @endforeach
            </x-table>
            <x-pagination :page="$rows" />
        @endif
    </div>
</x-page>
</div>
