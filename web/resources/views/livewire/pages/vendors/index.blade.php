@php($admin = auth()->user()->isAdmin())
<div>
<x-page :title="__('Daftar Pedagang')">
    <div data-masuk class="mb-4">
        <x-filters :placeholder="__('Cari kode, lapak, jenis makanan')" :active="$search !== '' || $swk !== '' || $food !== '' || $status !== ''">
            @if ($admin)
                <x-slot name="aksi"><x-button :href="route('vendors.create')" wire:navigate><x-icon name="plus" class="h-4 w-4" /><span class="max-sm:sr-only">{{ __('Tambah pedagang') }}</span></x-button></x-slot>
            @endif
            <x-filter model="swk" :label="__('SWK')" :options="$filters['swk']" lebar="lg:w-80" />
            <x-filter model="food" :label="__('Jenis makanan')" :options="$filters['food']" lebar="lg:w-44" />
            <x-filter model="status" :label="__('Status')" :options="$filters['status']" lebar="lg:w-44" />
        </x-filters>
    </div>

    <div data-masuk class="card">
        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada pedagang yang cocok')">
                    <p>{{ __('Ubah kata kunci atau hapus filter untuk melihat pedagang lain.') }}</p>
                    <x-button wire:click="resetFilters" class="mt-4">{{ __('Hapus filter') }}</x-button>
                </x-empty>
            @else
                <x-empty icon="users" :title="__('Belum ada data pedagang.')">{{ __('Pedagang perlu didaftarkan sebelum bisa menyetor.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar Pedagang')">
                @foreach ($rows as $r)
                    @php($v = $r['vendor'])
                    <tr class="baris" wire:key="pedagang-{{ $v->id }}">
                        <x-cell-title :title="$v->code" :href="route('vendors.show', $v->id)">
                            @unless ($v->is_active)<x-badge>{{ __('Nonaktif') }}</x-badge>@endunless
                        </x-cell-title>
                        <td data-label="{{ __('Jenis makanan') }}">{{ $v->food_type ?? '-' }}</td>
                        <td class="cell-kode" data-label="{{ __('SWK') }}">{{ $v->swk?->name ?? '-' }}</td>
                        <td class="cell-sembunyi" data-label="{{ __('Kode SWK') }}">{{ $v->swk?->code ?? '-' }}</td>
                        <td data-label="{{ __('No. lapak') }}">{{ $v->stall_no ?? '-' }}</td>
                        <td class="cell-menu num">
                            <x-row-menu id="menu-pedagang-{{ $v->id }}" :label="__('Aksi untuk').' '.$v->code">
                                <a href="{{ route('vendors.show', $v->id) }}" wire:navigate class="menu-item"><x-icon name="user" class="h-4 w-4" />{{ __('Lihat detail') }}</a>
                                @if ($admin)
                                    <a href="{{ route('vendors.edit', $v->id) }}" wire:navigate class="menu-item"><x-icon name="edit" class="h-4 w-4" />{{ __('Ubah') }}</a>
                                    <button type="button" wire:click="destroy({{ $v->id }})" data-yakin="{{ __('Hapus pedagang') }} {{ $v->code }}?" data-yakin-isi="{{ __('Riwayat dan saldo poinnya ikut terhapus dan tidak bisa dikembalikan. Setoran yang sudah tercatat tetap ada, tanpa nama pedagang.') }}" data-yakin-tombol="{{ __('Hapus pedagang') }}" data-yakin-bahaya class="menu-item !text-red-700"><x-icon name="trash" class="h-4 w-4" />{{ __('Hapus') }}</button>
                                @endif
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
