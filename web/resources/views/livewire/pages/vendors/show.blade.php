@php
    use App\Support\Format;
@endphp
<div>
<x-page :title="$vendor->code" :subtitle="$vendor->swk?->name.', '.$vendor->swk?->code" :simulasi="$simulasi ? __('termasuk setoran simulasi') : null">
    <x-slot name="stats">
        <x-stats :label="__('Ringkasan pedagang')" :items="[[__('Saldo poin'), Format::angka($balance), true], [__('No. lapak'), $vendor->stall_no ?? '-', false]]" />
    </x-slot>
    <x-slot name="actions">
        <x-button variant="secondary" :href="route('vendors.index')" wire:navigate>{{ __('Semua pedagang') }}</x-button>
        @if (auth()->user()->isAdmin())
            <x-button variant="secondary" :href="route('vendors.edit', $vendor->id)" wire:navigate><x-icon name="edit" class="h-4 w-4" />{{ __('Ubah') }}</x-button>
        @endif
    </x-slot>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_360px]">
        <section data-masuk class="card">
            <div class="card-head"><h2>{{ __('Riwayat poin') }}</h2></div>
            @if ($rows->isEmpty())
                <x-empty icon="history" :title="__('Belum ada riwayat poin.')">{{ __('Poin bertambah saat setoran pedagang diterima mesin.') }}</x-empty>
            @else
                <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Riwayat poin')">
                    @foreach ($rows as $r)
                        <tr class="baris" wire:key="poin-{{ $r['id'] }}">
                            <x-cell-title :title="$r['urut']['alasan']" />
                            <td data-label="{{ __('Ref') }}">{{ $r['ref'] ?? '-' }}</td>
                            <td class="num font-semibold" data-label="{{ __('Poin') }}">{{ $r['urut']['poin'] > 0 ? '+' : '' }}{{ Format::angka($r['urut']['poin']) }}</td>
                            <td class="num" data-label="{{ __('Waktu') }}">{{ $r['waktu'] }}</td>
                        </tr>
                    @endforeach
                </x-table>
                <x-pagination :page="$rows" />
            @endif
        </section>

        <div class="space-y-4">
            <section data-masuk class="card">
                <div class="card-head"><h2>{{ __('Data pedagang') }}</h2></div>
                <x-data-list class="py-2" :items="array_filter([__('Nama') => $vendor->name]) + [__('Jenis makanan') => $vendor->food_type, __('Status') => $vendor->is_active ? __('Aktif') : __('Nonaktif')]" />
            </section>
            @if ($canRedeem)
                <section data-masuk class="card">
                    <div class="card-head"><h2>{{ __('Tukar poin') }}</h2></div>
                    <form wire:submit="redeem" class="space-y-4 p-4">
                        <x-field name="points" :label="__('Jumlah poin')" type="number" min="1" wajib :hint="__('Paling banyak').' '.Format::angka(max(0, $balance)).' '.__('poin')" />
                        <x-field name="ref" :label="__('Ref penukaran')" :hint="__('Contoh RDM-001')" wajib />
                        <x-field name="note" :label="__('Catatan')" />
                        <x-button type="submit" wire:loading.attr="disabled" class="w-full">{{ __('Tukar poin') }}</x-button>
                    </form>
                </section>
            @endif
        </div>
    </div>
</x-page>
</div>
