@php($admin = auth()->user()->isAdmin())
<div>
<x-page :title="__('Daftar SWK')">
    <div data-masuk class="mb-4">
        <x-filters :placeholder="__('Cari kode, nama, atau kecamatan')" :active="$search !== '' || $district !== '' || $source !== '' || $status !== ''">
            @if ($admin)
                <x-slot name="aksi"><x-button :href="route('swk.create')" wire:navigate><x-icon name="plus" class="h-4 w-4" /><span class="max-sm:sr-only">{{ __('Tambah SWK') }}</span></x-button></x-slot>
            @endif
            <x-filter model="district" :label="__('Kecamatan')" :options="$filters['district']" lebar="lg:w-56" />
            <x-filter model="source" :label="__('Sumber data')" :options="$filters['source']" lebar="lg:w-56" />
            <x-filter model="status" :label="__('Status')" :options="$filters['status']" lebar="lg:w-44" />
        </x-filters>
    </div>

    <div data-masuk class="card">
        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada SWK yang cocok')">
                    <p>{{ __('Ubah kata kunci atau hapus filter untuk melihat SWK lain.') }}</p>
                    <x-button wire:click="resetFilters" class="mt-4">{{ __('Hapus filter') }}</x-button>
                </x-empty>
            @else
                <x-empty icon="pin" :title="__('Belum ada data SWK.')">{{ $admin ? __('Tambahkan SWK pertama sebelum mendaftarkan mesin.') : __('SWK Anda akan muncul setelah ditugaskan admin DISKOP.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar SWK')">
                @foreach ($rows as $r)
                    @php($s = $r['swk'])
                    <tr class="baris" wire:key="swk-{{ $s->id }}">
                        <x-cell-title :title="$s->name">
                            @unless ($s->is_active)<x-badge>{{ __('Nonaktif') }}</x-badge>@endunless
                        </x-cell-title>
                        <td class="cell-kode" data-label="{{ __('Kode') }}">{{ $s->code }}</td>
                        <td data-label="{{ __('Kecamatan') }}">{{ $s->district ?? '-' }}</td>
                        <td class="num" data-label="{{ __('Lapak aktif') }}">{{ $s->active_stalls }}</td>
                        <td class="num cell-sembunyi" data-label="{{ __('Mesin') }}">{{ $s->devices_count }}</td>
                        <td class="cell-baris" data-label="{{ __('Sumber data') }}">{{ $s->data_source ?? '-' }}</td>
                        @if ($admin)
                            <td class="cell-menu num">
                                <x-row-menu id="menu-swk-{{ $s->id }}" :label="__('Aksi untuk').' '.$s->code">
                                    <a href="{{ route('swk.edit', $s->id) }}" wire:navigate class="menu-item"><x-icon name="edit" class="h-4 w-4" />{{ __('Ubah') }}</a>
                                    <button type="button" wire:click="destroy({{ $s->id }})" data-yakin="{{ __('Hapus SWK') }} {{ $s->code }}?" data-yakin-isi="{{ __('SWK yang masih punya mesin atau pedagang tidak bisa dihapus.') }}" data-yakin-tombol="{{ __('Hapus SWK') }}" data-yakin-bahaya class="menu-item !text-red-700"><x-icon name="trash" class="h-4 w-4" />{{ __('Hapus') }}</button>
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
