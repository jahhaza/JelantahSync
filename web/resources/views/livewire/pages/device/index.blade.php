@php
    $admin = auth()->user()->isAdmin();
    $filtered = $tab !== '' || $search !== '' || $swk !== '' || $source !== '' || $lifecycle !== '';
    $tabs = collect(['' => __('Semua'), 'red' => __('label.device.red'), 'yellow' => __('label.device.yellow'), 'green' => __('label.device.green'), 'offline' => __('label.device.offline')])
        ->map(fn ($teks, $key) => [$teks, $counts[$key] ?? 0])->all();
@endphp
<div>
<x-page :title="__('Mesin')" :subtitle="__('Isi tangki dan kondisi tiap mesin, waktu dalam WIB')" :simulasi="$simulated ? $simulated.' '.__('dari').' '.$total.' '.__('mesin') : null">
    @if ($admin)
        <x-slot name="actions">
            <x-button :href="route('devices.create')" wire:navigate><x-icon name="plus" class="h-4 w-4" />{{ __('Tambah mesin') }}</x-button>
        </x-slot>
    @endif

    <div data-masuk class="card">
        <x-tabs :items="$tabs" model="tab" :active="$tab" :label="__('Saring menurut kondisi')" class="mx-3 mt-3" />

        <x-filters :placeholder="__('Cari kode mesin atau SWK')" :active="$filtered">
            <x-select wire:model.live="swk" :label="__('SWK')" :all="__('Semua SWK')" :options="$swks->mapWithKeys(fn ($s) => [$s->id => $s->code.' '.$s->name])" class="lg:w-56" />
            @if ($sources->count() > 1 || $source !== '')
                <x-select wire:model.live="source" :label="__('Sumber data')" :all="__('Semua sumber')" :options="\App\Models\Device::SOURCES" />
            @endif
            @if ($lifecycles->count() > 1 || $lifecycle !== '')
                <x-select wire:model.live="lifecycle" :label="__('Status operasional')" :all="__('Semua status')" :options="__('label.lifecycle')" />
            @endif
        </x-filters>

        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada mesin yang cocok')">{{ __('Ubah kata kunci atau hapus filter untuk melihat mesin lain.') }}</x-empty>
            @else
                <x-empty icon="device" :title="__('Belum ada data mesin.')">{{ $admin ? __('Tambahkan mesin pertama untuk mulai memantau isi tangki.') : __('Mesin pada SWK Anda akan muncul setelah didaftarkan admin DISKOP.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar Mesin')">
                @foreach ($rows as $r)
                    @php($d = $r['device'])
                    <tr wire:key="mesin-{{ $d->id }}">
                        <x-cell-title :title="$d->swk?->name ?? $d->code" :code="$d->code" :href="route('devices.show', $d->id)">
                            @if ($d->source !== $usual['source'])<x-badge>{{ \App\Models\Device::SOURCES[$d->source] ?? $d->source }}</x-badge>@endif
                            @if ($d->protocol !== $usual['protocol'])<x-badge>{{ $d->protocol }}</x-badge>@endif
                            @if ($d->status !== $usual['status'])<x-badge>{{ __('label.lifecycle')[$d->status] ?? $d->status }}</x-badge>@endif
                        </x-cell-title>
                        <td class="cell-wide"><x-status :status="$r['condition']" /></td>
                        <td class="cell-wide" data-label="{{ __('Isi tangki') }}"><x-level :pct="$r['level_pct']" :liter="$r['liter']" :status="$r['condition']" /></td>
                        <td class="num" data-label="{{ __('Sync terakhir') }}">{{ $r['sync'] }}</td>
                        <td class="num" data-label="{{ __('Prediksi penuh') }}">{{ $r['penuh'] }}</td>
                        <td class="cell-menu num">
                            <x-row-menu id="menu-mesin-{{ $d->id }}" :label="__('Aksi untuk').' '.$d->code">
                                <a href="{{ route('devices.show', $d->id) }}" wire:navigate class="menu-item"><x-icon name="device" class="h-4 w-4" />{{ __('Lihat detail') }}</a>
                                <a href="{{ route('devices.sync-log', $d->id) }}" wire:navigate class="menu-item"><x-icon name="history" class="h-4 w-4" />{{ __('Log Sync') }}</a>
                                @if ($admin)
                                    <a href="{{ route('devices.edit', $d->id) }}" wire:navigate class="menu-item"><x-icon name="edit" class="h-4 w-4" />{{ __('Ubah') }}</a>
                                    <button type="button" wire:click="destroy({{ $d->id }})" wire:confirm="{{ __('Hapus mesin') }} {{ $d->code }}?" class="menu-item !text-red-700"><x-icon name="trash" class="h-4 w-4" />{{ __('Hapus') }}</button>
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
