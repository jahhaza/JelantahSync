@php($admin = auth()->user()->isAdmin())
<div>
<x-page :title="__('Daftar Mesin')" :simulasi="$simulated ? $simulated.' '.__('dari').' '.$total.' '.__('mesin') : null">
    <div data-masuk class="mb-4">
        <x-filters :placeholder="__('Cari kode mesin atau SWK')" :active="$kondisi !== '' || $search !== '' || $swk !== '' || $source !== '' || $lifecycle !== ''">
            @if ($admin)
                <x-slot name="aksi"><x-button :href="route('devices.create')" wire:navigate><x-icon name="plus" class="h-4 w-4" /><span class="max-sm:sr-only">{{ __('Tambah mesin') }}</span></x-button></x-slot>
            @endif
            <x-filter model="kondisi" :label="__('Kondisi')" :options="$filters['kondisi']" lebar="lg:w-44" />
            <x-filter model="swk" :label="__('SWK')" :options="$filters['swk']" lebar="lg:w-80" />
            <x-filter model="source" :label="__('Sumber data')" :options="$filters['source']" lebar="lg:w-44" />
            <x-filter model="lifecycle" :label="__('Operasional')" :options="$filters['lifecycle']" lebar="lg:w-44" />
        </x-filters>
    </div>

    <div data-masuk class="card">
        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada mesin yang cocok')">
                    <p>{{ __('Ubah kata kunci atau hapus filter untuk melihat mesin lain.') }}</p>
                    <x-button wire:click="resetFilters" class="mt-4">{{ __('Hapus filter') }}</x-button>
                </x-empty>
            @else
                <x-empty icon="device" :title="__('Belum ada data mesin.')">{{ $admin ? __('Tambahkan mesin pertama untuk mulai memantau isi tangki.') : __('Mesin pada SWK Anda akan muncul setelah didaftarkan admin DISKOP.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar Mesin')">
                @foreach ($rows as $r)
                    @php($d = $r['device'])
                    <tr class="baris" wire:key="mesin-{{ $d->id }}">
                        <x-cell-title :title="$d->swk?->name ?? $d->code" :href="route('devices.show', $d->id)">
                            @if ($d->source !== $usual['source'])<x-badge>{{ \App\Models\Device::SOURCES[$d->source] ?? $d->source }}</x-badge>@endif
                            @if ($d->protocol !== $usual['protocol'])<x-badge>{{ $d->protocol }}</x-badge>@endif
                            @if ($d->status !== $usual['status'])<x-badge>{{ __('label.lifecycle')[$d->status] ?? $d->status }}</x-badge>@endif
                        </x-cell-title>
                        <td data-label="{{ __('Kode mesin') }}">{{ $d->code }}</td>
                        <td data-label="{{ __('Kondisi') }}"><x-status :status="$r['condition']" /></td>
                        <td class="cell-wide" data-label="{{ __('Isi tangki') }}"><x-isi-tangki :pct="$r['level_pct']" :liter="$r['liter']" /></td>
                        <td class="num" data-label="{{ __('Sync terakhir') }}">{{ $r['sync'] }}</td>
                        <td class="num" data-label="{{ __('Prediksi penuh') }}">{{ $r['penuh'] }}</td>
                        <td class="cell-menu num">
                            <x-row-menu id="menu-mesin-{{ $d->id }}" :label="__('Aksi untuk').' '.$d->code">
                                <a href="{{ route('devices.show', $d->id) }}" wire:navigate class="menu-item"><x-icon name="device" class="h-4 w-4" />{{ __('Lihat detail') }}</a>
                                <a href="{{ route('devices.sync-log', $d->id) }}" wire:navigate class="menu-item"><x-icon name="history" class="h-4 w-4" />{{ __('Log Sync') }}</a>
                                @if ($admin)
                                    <a href="{{ route('devices.edit', $d->id) }}" wire:navigate class="menu-item"><x-icon name="edit" class="h-4 w-4" />{{ __('Ubah') }}</a>
                                    <button type="button" wire:click="destroy({{ $d->id }})" data-yakin="{{ __('Hapus mesin') }} {{ $d->code }}?" data-yakin-isi="{{ __('Mesin yang sudah pernah mengirim data atau masuk rencana angkut tidak bisa dihapus. Ubah status operasionalnya kalau mesin tidak dipakai lagi.') }}" data-yakin-tombol="{{ __('Hapus mesin') }}" data-yakin-bahaya class="menu-item !text-red-700"><x-icon name="trash" class="h-4 w-4" />{{ __('Hapus') }}</button>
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
