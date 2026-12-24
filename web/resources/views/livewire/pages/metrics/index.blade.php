@php
    use App\Support\Format;
@endphp
<div data-gulir>
<x-page :title="__('Metrik SWK')" :simulasi="$simulasi ? __('termasuk data simulasi') : null">
    <div data-masuk class="mb-4">
        <x-filters :placeholder="__('Cari kode atau nama SWK')" :active="$search !== '' || $week !== ''">
            <x-slot name="aksi">
                <x-button variant="secondary" :href="route('exports', ['dataset' => 'swk-metrics'])"><x-icon name="download" class="h-4 w-4" /><span class="max-sm:sr-only">{{ __('Unduh CSV') }}</span></x-button>
            </x-slot>
            <x-filter model="week" :label="__('Minggu')" :options="$filters['week']" lebar="lg:w-56" />
        </x-filters>
    </div>

    <div data-masuk class="card">
        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada metrik yang cocok')">
                    <p>{{ __('Ubah kata kunci atau hapus filter untuk melihat SWK lain.') }}</p>
                    <x-button wire:click="resetFilters" class="mt-4">{{ __('Hapus filter') }}</x-button>
                </x-empty>
            @else
                <x-empty icon="chart" :title="__('Belum ada metrik mingguan.')">{{ __('Rekap muncul setelah ada setoran pertama.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Metrik mingguan per SWK')">
                @foreach ($rows as $row)
                    <tr data-muncul class="baris" wire:key="metrik-{{ $row['swk_code'] }}-{{ $row['week'] }}">
                        <x-cell-title :title="$row['swk_name']" />
                        <td data-label="{{ __('Kode SWK') }}">{{ $row['swk_code'] }}</td>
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
