@php($admin = auth()->user()->isAdmin())
<div>
<x-page :title="__('Daftar Pedagang')" :subtitle="__('Penyetor minyak jelantah di tiap SWK')">
    @if ($admin)
        <x-slot name="actions">
            <x-button :href="route('vendors.create')" wire:navigate><x-icon name="plus" class="h-4 w-4" />{{ __('Tambah Pedagang') }}</x-button>
        </x-slot>
    @endif

    <div data-masuk class="card">
        <x-filters :placeholder="__('Cari kode, lapak, jenis makanan')" :active="$search !== '' || $swk !== ''">
            <x-select wire:model.live="swk" :label="__('SWK')" :all="__('Semua SWK')" :options="$swks" class="lg:w-56" />
        </x-filters>

        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada pedagang yang cocok')">{{ __('Ubah kata kunci atau hapus filter untuk melihat pedagang lain.') }}</x-empty>
            @else
                <x-empty icon="users" :title="__('Belum ada data pedagang.')">{{ __('Pedagang perlu didaftarkan sebelum bisa menyetor.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar Pedagang')">
                @foreach ($rows as $r)
                    @php($v = $r['vendor'])
                    <tr wire:key="pedagang-{{ $v->id }}">
                        <x-cell-title :title="$v->code" :code="$v->food_type ?? __('Jenis makanan belum diisi')" :href="route('vendors.show', $v->id)">
                            @unless ($v->is_active)<x-badge>{{ __('Nonaktif') }}</x-badge>@endunless
                        </x-cell-title>
                        <td data-label="{{ __('SWK') }}">{{ $v->swk?->name }}<span class="block text-xs text-slate-600">{{ $v->swk?->code }}</span></td>
                        <td data-label="{{ __('No. lapak') }}">{{ $v->stall_no ?? '-' }}</td>
                        <td class="cell-menu num">
                            <x-row-menu id="menu-pedagang-{{ $v->id }}" :label="__('Aksi untuk').' '.$v->code">
                                <a href="{{ route('vendors.show', $v->id) }}" wire:navigate class="menu-item"><x-icon name="user" class="h-4 w-4" />{{ __('Lihat detail') }}</a>
                                @if ($admin)
                                    <a href="{{ route('vendors.edit', $v->id) }}" wire:navigate class="menu-item"><x-icon name="edit" class="h-4 w-4" />{{ __('Ubah') }}</a>
                                    <button type="button" wire:click="destroy({{ $v->id }})" wire:confirm="{{ __('Hapus pedagang') }} {{ $v->code }}?" class="menu-item !text-red-700"><x-icon name="trash" class="h-4 w-4" />{{ __('Hapus') }}</button>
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
