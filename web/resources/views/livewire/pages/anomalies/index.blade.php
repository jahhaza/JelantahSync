@php
    $filtered = $status !== '' || $search !== '' || $severity !== '';
    $tabs = collect(['' => __('Semua')] + $statuses)->map(fn ($teks, $key) => [$teks, $counts[$key] ?? 0])->all();
    $tingkat = ['high' => 'red', 'medium' => 'yellow', 'low' => 'gray'];
@endphp
<div>
<x-page :title="__('Daftar Anomali')" :subtitle="__('Periksa yang terbuka dan bertingkat tinggi lebih dulu')" :simulasi="$simulasi ? __('termasuk data simulasi') : null">
    <x-slot name="actions">
        <x-button variant="secondary" :href="route('exports', array_filter(['dataset' => 'anomalies', 'status' => $status, 'severity' => $severity]))"><x-icon name="download" class="h-4 w-4" />{{ __('Unduh CSV') }}</x-button>
    </x-slot>

    <div data-masuk class="card">
        <x-tabs :items="$tabs" model="status" :active="$status" :label="__('Saring menurut status')" class="mx-3 mt-3" />

        <x-filters :placeholder="__('Cari jenis, mesin, atau SWK')" :active="$filtered">
            <x-select wire:model.live="severity" :label="__('Tingkat')" :all="__('Semua tingkat')" :options="__('label.severity')" class="lg:w-48" />
        </x-filters>

        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada anomali yang cocok')">{{ __('Ubah kata kunci atau hapus filter untuk melihat anomali lain.') }}</x-empty>
            @else
                <x-empty icon="check" :title="__('Tidak ada anomali.')">{{ __('Kejadian yang perlu diperiksa akan muncul di sini.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar Anomali')">
                @foreach ($rows as $r)
                    @php($a = $r['anomali'])
                    <tr wire:key="anomali-{{ $a->id }}">
                        <x-cell-title :title="$r['jenis']" :code="\App\Support\Format::bukti($a->code, $a->detail) ?? $a->code" />
                        <td data-label="{{ __('Mesin') }}">
                            @if ($a->device)
                                <a href="{{ route('devices.show', $a->device_id) }}" wire:navigate class="link block max-lg:py-1">{{ $a->device->swk?->name ?? $a->device->code }}<span class="block text-xs font-normal text-slate-600">{{ $a->device->code }}</span></a>
                            @else
                                {{ __('Perangkat tidak dikenal') }}
                            @endif
                        </td>
                        <td data-label="{{ __('Tingkat') }}"><x-badge :tone="$tingkat[$a->severity] ?? 'gray'" :icon="$a->severity === 'high' ? 'alert' : null">{{ __('label.severity')[$a->severity] ?? $a->severity }}</x-badge></td>
                        <td data-label="{{ __('Status') }}">{{ $statuses[$a->status] ?? $a->status }}</td>
                        <td class="num" data-label="{{ __('Waktu') }}">{{ \App\Support\Format::waktu($a->created_at) }}</td>
                        @isset($columns['catatan'])
                            <td class="cell-wide lg:max-w-[240px]" @if ($a->notes) data-label="{{ __('Catatan') }}" @endif><span class="line-clamp-2 text-slate-600">{{ $a->notes }}</span></td>
                        @endisset
                        <td class="cell-wide num"><x-button variant="secondary" wire:click="edit({{ $a->id }})" aria-label="{{ __('Tinjau') }} {{ $r['jenis'] }}, {{ $a->device?->code }}" class="max-lg:w-full lg:min-h-[36px]">{{ __('Tinjau') }}</x-button></td>
                    </tr>
                @endforeach
            </x-table>
            <x-pagination :page="$rows" />
        @endif
    </div>

    @if ($editing)
        <x-dialog id="tinjau-{{ $editing->id }}" :title="__('label.anomaly.'.$editing->code)" cancel="cancel">
            <form wire:submit="save" class="space-y-4">
                <p class="text-xs text-slate-600">{{ $editing->device ? ($editing->device->swk?->name ?? '').' ('.$editing->device->code.')' : __('Perangkat tidak dikenal') }}, {{ \App\Support\Format::waktu($editing->created_at) }} WIB</p>
                <x-notice icon="alert"><strong class="font-semibold">{{ __('Yang tercatat') }}:</strong> {{ \App\Support\Format::bukti($editing->code, $editing->detail) ?? __('tidak ada rincian') }}
                    <span class="block text-xs text-slate-600">{{ __('Kode') }} {{ $editing->code }}</span>
                </x-notice>
                <x-field name="newStatus" :label="__('Status')"><x-select wire:model="newStatus" :label="__('Status')" :options="$statuses" /></x-field>
                <x-field name="notes" :label="__('Catatan peninjau')">
                    <textarea wire:model="notes" rows="4" aria-label="{{ __('Catatan peninjau') }}" class="field w-full"></textarea>
                </x-field>
                <div class="flex justify-end gap-2">
                    <x-button variant="secondary" wire:click="cancel">{{ __('Batal') }}</x-button>
                    <x-button type="submit" wire:loading.attr="disabled">{{ __('Simpan') }}</x-button>
                </div>
            </form>
        </x-dialog>
    @endif
</x-page>
</div>
