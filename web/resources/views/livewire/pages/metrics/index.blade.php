@php
    use App\Support\Format;
@endphp
<div data-gulir>
<x-page :title="__('Metrik SWK')" :subtitle="__('Rekap mingguan per SWK, Senin sampai Minggu')" :simulasi="$simulasi ? __('termasuk data simulasi') : null">
    <x-slot name="actions">
        <x-button variant="secondary" :href="route('exports', ['dataset' => 'swk-metrics'])"><x-icon name="download" class="h-4 w-4" />{{ __('Unduh CSV') }}</x-button>
    </x-slot>

    <div data-masuk class="card">
        <x-filters :placeholder="__('Cari kode atau nama SWK')" :active="$search !== '' || $week !== ''">
            <x-select wire:model.live="week" :label="__('Minggu')" :all="__('Semua minggu')" :options="$weeks" />
        </x-filters>

        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada metrik yang cocok')">{{ __('Ubah kata kunci atau hapus filter untuk melihat SWK lain.') }}</x-empty>
            @else
                <x-empty icon="chart" :title="__('Belum ada metrik mingguan.')">{{ __('Rekap muncul setelah ada setoran pertama.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Metrik mingguan per SWK')">
                @foreach ($rows as $row)
                    <tr data-muncul wire:key="metrik-{{ $row['swk_code'] }}-{{ $row['week'] }}">
                        <x-cell-title :title="$row['swk_name']" :code="$row['swk_code']" />
                        <td class="num" data-label="{{ __('Minggu') }}">{{ $weeks[$row['week']] }}</td>
                        <td class="num font-semibold" data-label="{{ __('Terkumpul') }}">{{ Format::liter($row['urut']['liter']) }}</td>
                        <td class="num" data-label="{{ __('Pedagang aktif') }}">{{ Format::angka($row['urut']['pedagang']) }}</td>
                        <td class="num" data-label="{{ __('Setoran ditolak') }}">{{ Format::persen($row['urut']['ditolak'], 1) }}</td>
                        <td class="num" data-label="{{ __('Anomali') }}">{{ Format::angka($row['urut']['anomali']) }}</td>
                    </tr>
                @endforeach
            </x-table>
            <x-pagination :page="$rows" />
        @endif
    </div>
</x-page>
</div>
