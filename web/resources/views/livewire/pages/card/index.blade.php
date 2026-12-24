@php($admin = auth()->user()->isAdmin())
<div>
<x-page :title="__('Daftar Kartu')" :subtitle="__('UID diketik manual, pembaca kartu belum tersedia')">
    @if ($admin)
        <x-slot name="actions">
            <x-button :href="route('cards.create')" wire:navigate><x-icon name="plus" class="h-4 w-4" />{{ __('Tambah Kartu') }}</x-button>
        </x-slot>
    @endif

    <div data-masuk class="card">
        <x-filters :placeholder="__('Cari UID, pemegang, atau SWK')" :active="$search !== ''" />

        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada kartu yang cocok')">{{ __('Ubah kata kunci atau hapus filter untuk melihat kartu lain.') }}</x-empty>
            @else
                <x-empty icon="card" :title="__('Belum ada data kartu.')">{{ __('Kartu menghubungkan setoran di mesin dengan pedagang.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar Kartu')">
                @foreach ($rows as $r)
                    <tr wire:key="kartu-{{ $r['id'] }}">
                        <x-cell-title :title="$r['urut']['pemegang']" :code="$r['urut']['uid']">
                            @unless ($r['is_active'])<x-badge>{{ __('Nonaktif') }}</x-badge>@endunless
                        </x-cell-title>
                        <td data-label="{{ __('Jenis pemegang') }}">{{ $r['urut']['jenis'] }}</td>
                        <td data-label="{{ __('SWK') }}">{{ $r['urut']['swk'] ?? '-' }}</td>
                        @if ($admin)
                            <td class="cell-menu num">
                                <x-row-menu id="menu-kartu-{{ $r['id'] }}" :label="__('Aksi untuk').' '.$r['urut']['uid']">
                                    <a href="{{ route('cards.edit', $r['id']) }}" wire:navigate class="menu-item"><x-icon name="edit" class="h-4 w-4" />{{ __('Ubah') }}</a>
                                    <button type="button" wire:click="destroy({{ $r['id'] }})" wire:confirm="{{ __('Hapus kartu') }} {{ $r['urut']['uid'] }}?" class="menu-item !text-red-700"><x-icon name="trash" class="h-4 w-4" />{{ __('Hapus') }}</button>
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
