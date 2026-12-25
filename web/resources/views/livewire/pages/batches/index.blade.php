@php
    use App\Support\Format;
@endphp
<div>
<x-page :title="__('Daftar Batch')" :simulasi="$simulasi ? __('termasuk data simulasi') : null">
    <x-slot name="stats">
        <x-stats :label="__('Ringkasan batch')" :items="[
            [__('Siap dibatch'), Format::liter($siap->liter, 0), true],
            [__('Pengangkutan'), Format::angka($siap->jumlah), false],
        ]" />
    </x-slot>
    @error('batch')<x-notice icon="alert" role="alert" class="mb-4">{{ $message }}</x-notice>@enderror

    <div data-masuk class="mb-4">
        <x-filters :placeholder="__('Cari kode batch')" :active="$search !== '' || $status !== ''">
            @if (auth()->user()->isAdmin())
                <x-slot name="aksi"><x-button wire:click="create" :disabled="! $siap->jumlah" data-yakin="{{ __('Buat batch sekarang?') }}" data-yakin-isi="{{ Format::angka($siap->jumlah) }} {{ __('pengangkutan') }} ({{ Format::liter($siap->liter, 0) }}) {{ __('digabung menjadi satu batch.') }}" data-yakin-tombol="{{ __('Buat batch') }}" wire:loading.attr="disabled"><x-icon name="plus" class="h-4 w-4" /><span class="max-sm:sr-only">{{ __('Buat batch') }}</span></x-button></x-slot>
            @endif
            <x-filter model="status" :label="__('Status')" :options="$filters['status']" lebar="lg:w-44" />
        </x-filters>
    </div>

    <div data-masuk class="card">
        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada batch yang cocok')">
                    <p>{{ __('Ubah kata kunci atau hapus filter untuk melihat batch lain.') }}</p>
                    <x-button wire:click="resetFilters" class="mt-4">{{ __('Hapus filter') }}</x-button>
                </x-empty>
            @else
                <x-empty icon="batch" :title="__('Belum ada batch.')">{{ $siap->jumlah ? __('Buat batch supaya asal minyaknya bisa ditelusuri sampai ke pedagang.') : __('Batch dibuat admin dari pengangkutan yang sudah tercatat.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar Batch')">
                @foreach ($rows as $r)
                    <tr class="baris" wire:key="batch-{{ $r['id'] }}">
                        <x-cell-title :title="$r['urut']['kode']" :href="route('batches.show', $r['id'])" />
                        <td class="num" data-label="{{ __('Dibuat') }}">{{ $r['dibuat'] }}</td>
                        <td class="num" data-label="{{ __('Volume') }}">{{ Format::liter($r['urut']['volume']) }}</td>
                        <td class="num" data-label="{{ __('Pengangkutan') }}">{{ $r['urut']['angkut'] }}</td>
                        <td data-label="{{ __('Status') }}">{{ $r['urut']['status'] }}</td>
                        <td class="cell-menu num">
                            <x-row-menu id="menu-batch-{{ $r['id'] }}" :label="__('Aksi untuk').' '.$r['urut']['kode']">
                                <a href="{{ route('batches.show', $r['id']) }}" wire:navigate class="menu-item"><x-icon name="next" class="h-4 w-4" />{{ __('Lihat detail') }}</a>
                            </x-row-menu>
                        </td>
                    </tr>
                @endforeach
            </x-table>
            <x-pagination :page="$rows" />
        @endif
    </div>
</x-page>
</div>
