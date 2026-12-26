@php($admin = auth()->user()->isAdmin())
<div>
<x-page :title="__('Daftar Kartu')">
    <div data-masuk class="mb-4">
        <x-filters :placeholder="__('Cari UID, pemegang, atau SWK')" :active="$search !== '' || $holder !== '' || $status !== ''">
            @if ($admin)
                <x-slot name="aksi"><x-button :href="route('cards.create')" wire:navigate><x-icon name="plus" class="h-4 w-4" /><span class="max-sm:sr-only">{{ __('Tambah kartu') }}</span></x-button></x-slot>
            @endif
            <x-filter model="holder" :label="__('Jenis pemegang')" :options="$filters['holder']" lebar="lg:w-44" />
            <x-filter model="status" :label="__('Status')" :options="$filters['status']" lebar="lg:w-44" />
        </x-filters>
    </div>

    <div data-masuk class="card">
        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada kartu yang cocok')">
                    <p>{{ __('Ubah kata kunci atau hapus filter untuk melihat kartu lain.') }}</p>
                    <x-button wire:click="resetFilters" class="mt-4">{{ __('Hapus filter') }}</x-button>
                </x-empty>
            @else
                <x-empty icon="card" :title="__('Belum ada data kartu.')">{{ __('Kartu menghubungkan setoran di mesin dengan pedagang.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar Kartu')">
                @foreach ($rows as $r)
                    <tr class="baris" wire:key="kartu-{{ $r['id'] }}">
                        <x-cell-title :title="$r['urut']['pemegang']">
                            @unless ($r['is_active'])<x-badge>{{ __('Nonaktif') }}</x-badge>@endunless
                        </x-cell-title>
                        <td class="cell-kode" data-label="{{ __('UID kartu') }}">{{ $r['urut']['uid'] }}</td>
                        <td data-label="{{ __('Jenis pemegang') }}">{{ $r['urut']['jenis'] }}</td>
                        <td data-label="{{ __('SWK') }}">{{ $r['urut']['swk'] ?? '-' }}</td>
                        <td class="cell-sembunyi" data-label="{{ __('Kode SWK') }}">{{ $r['urut']['kode_swk'] ?? '-' }}</td>
                        @if ($admin)
                            <td class="cell-menu num">
                                <x-row-menu id="menu-kartu-{{ $r['id'] }}" :label="__('Aksi untuk').' '.$r['urut']['uid']">
                                    <a href="{{ route('cards.edit', $r['id']) }}" wire:navigate class="menu-item"><x-icon name="edit" class="h-4 w-4" />{{ __('Ubah') }}</a>
                                    <button type="button" wire:click="destroy({{ $r['id'] }})" data-yakin="{{ __('Hapus kartu') }} {{ $r['urut']['uid'] }}?" data-yakin-isi="{{ __('Kartu harus didaftarkan ulang kalau ingin dipakai lagi.') }}" data-yakin-tombol="{{ __('Hapus kartu') }}" data-yakin-bahaya class="menu-item !text-red-700"><x-icon name="trash" class="h-4 w-4" />{{ __('Hapus') }}</button>
                                </x-row-menu>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </x-table>
            <x-pagination :page="$rows" />
        @endif
    </div>
</x-page>
</div>
