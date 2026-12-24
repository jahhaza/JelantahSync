@php
    use App\Support\Format;

    $t = $report['totals'];
    $perSwk = $tab === '';
@endphp
<div data-gulir>
<x-page :title="__('Laporan Bulanan')" :subtitle="\Illuminate\Support\Carbon::parse($report['month'].'-01')->translatedFormat('F Y')" :simulasi="$simulasi ? __('termasuk data simulasi') : null">
    <x-slot name="stats">
        <x-stats :label="__('Ringkasan bulan ini')" :items="[
            [__('Liter terkumpul'), Format::liter($t['volume_l']), true],
            [__('Liter terjual'), Format::liter($t['sold_l']), false],
            [__('Setoran ditolak'), $t['rejected_deposits'], false],
            [__('Estimasi nilai'), Format::rupiah($t['estimated_value']), false],
        ]" />
    </x-slot>

    <div data-masuk class="card">
        <div class="flex flex-wrap items-center justify-between gap-2 px-3 pt-3">
            <x-tabs :items="['' => [__('Per SWK'), count($report['swk'])], 'pedagang' => [__('Per Pedagang'), count($report['vendors'])]]" model="tab" :active="$tab" :label="__('Rincian laporan')" />
            @if ($t['sold_l'] == 0)<p class="text-xs text-slate-600">{{ __('Belum ada penjualan') }}</p>@endif
        </div>
        <x-filters :placeholder="$perSwk ? __('Cari kode atau nama SWK') : __('Cari kode pedagang atau SWK')" :active="$search !== ''">
            <div>
                <input type="month" wire:model.live="month" aria-label="{{ __('Bulan laporan') }}" class="field w-full" />
                @error('month')<p role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <x-button variant="secondary" :href="route('exports', ['dataset' => 'monthly-report', 'month' => $month])"><x-icon name="download" class="h-4 w-4" />{{ __('Unduh CSV') }}</x-button>
        </x-filters>

        @if ($rows->isEmpty())
            <x-empty icon="report" :title="$search === '' ? __('Belum ada data bulan ini.') : __('Tidak ada baris yang cocok')">{{ $search === '' ? __('Pilih bulan lain, atau tunggu setoran pertama.') : __('Ubah kata kunci atau hapus filter.') }}</x-empty>
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="$perSwk ? __('Laporan per SWK') : __('Laporan per pedagang')">
                @foreach ($rows as $r)
                    @php($u = $r['urut'])
                    <tr data-muncul wire:key="laporan-{{ $tab }}-{{ $r['kode'] }}">
                        <x-cell-title :title="$r['nama'] ?? $r['kode']" :code="$perSwk ? $r['kode'] : $r['swk']" />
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
