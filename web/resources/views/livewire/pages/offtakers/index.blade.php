@php
    use App\Support\Format;
@endphp
<div>
<x-page :title="__('Master Offtaker')" :subtitle="__('Pembeli batch jelantah dan harga belinya')">
    <x-slot name="actions">
        <x-button wire:click="create"><x-icon name="plus" class="h-4 w-4" />{{ __('Tambah Offtaker') }}</x-button>
    </x-slot>

    @error('offtaker')<x-notice icon="alert" role="alert" class="mb-4">{{ $message }}</x-notice>@enderror

    <div data-masuk class="card">
        <x-filters :placeholder="__('Cari nama offtaker')" :active="$search !== ''" />

        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada offtaker yang cocok')">{{ __('Ubah kata kunci atau hapus filter untuk melihat offtaker lain.') }}</x-empty>
            @else
                <x-empty icon="building" :title="__('Belum ada offtaker.')">{{ __('Tambahkan pembeli sebelum menjual batch.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar offtaker')">
                @foreach ($rows as $r)
                    <tr wire:key="offtaker-{{ $r['id'] }}">
                        <td class="cell-title font-semibold">{{ $r['urut']['nama'] }}</td>
                        <td class="num" data-label="{{ __('Harga per liter') }}">{{ Format::rupiah($r['urut']['harga']) }}</td>
                        <td class="num" data-label="{{ __('Penjualan') }}">{{ $r['urut']['penjualan'] }}</td>
                        <td class="cell-menu num">
                            <x-row-menu id="menu-offtaker-{{ $r['id'] }}" :label="__('Aksi untuk').' '.$r['urut']['nama']">
                                <button type="button" wire:click="edit({{ $r['id'] }})" class="menu-item"><x-icon name="edit" class="h-4 w-4" />{{ __('Ubah') }}</button>
                                <button type="button" wire:click="destroy({{ $r['id'] }})" wire:confirm="{{ __('Hapus offtaker') }} {{ $r['urut']['nama'] }}?" class="menu-item !text-red-700"><x-icon name="trash" class="h-4 w-4" />{{ __('Hapus') }}</button>
                            </x-row-menu>
                        </td>
                    </tr>
                @endforeach
            </x-table>
            <x-pagination :page="$rows" />
        @endif
    </div>

    @if ($formOpen)
        <x-dialog id="form-offtaker" :title="$editingId ? __('Ubah Offtaker') : __('Tambah Offtaker')" cancel="cancel">
            <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
                <x-field name="name" :label="__('Nama')" wajib class="sm:col-span-2" />
                <x-field name="price_per_l" :label="__('Harga per liter (Rp)')" type="number" step="0.01" min="0" class="sm:col-span-2" />
                <x-field name="lat" :label="__('Latitude')" inputmode="decimal" />
                <x-field name="lng" :label="__('Longitude')" inputmode="decimal" />
                <p class="text-xs text-slate-600 sm:col-span-2">{{ $editingId ? __('Isi koordinat hanya bila lokasinya berubah.') : __('Koordinat boleh dikosongkan, tetapi harus diisi berpasangan.') }}</p>
                <div class="flex justify-end gap-2 sm:col-span-2">
                    <x-button variant="secondary" wire:click="cancel">{{ __('Batal') }}</x-button>
                    <x-button type="submit" wire:loading.attr="disabled">{{ $editingId ? __('Simpan perubahan') : __('Simpan') }}</x-button>
                </div>
            </form>
        </x-dialog>
    @endif
</x-page>
</div>
