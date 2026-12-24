@php
    $filtered = $status !== '' || $search !== '' || $severity !== '' || $code !== '';
    $tabs = collect(['' => __('Semua')] + $statuses)->map(fn ($teks, $key) => [$teks, $counts[$key] ?? 0])->all();
    $kartu = collect(__('label.severity'))->map(fn ($teks, $key) => [$teks, $levels[$key] ?? 0, $key])->all();
    // Hanya yang tersimpan pada anomali itu; baris tanpa nilai tidak ditampilkan.
    $rincian = fn ($a) => \App\Support\Format::rincian($a->detail) + array_filter([
        __('Pedagang') => $a->vendor && auth()->user()->can('view', $a->vendor) ? "{$a->vendor->name} ({$a->vendor->code})" : null,
        __('Status') => $statuses[$a->status] ?? $a->status,
        __('Tercatat') => \App\Support\Format::waktu($a->created_at),
        __('Ditinjau') => $a->reviewed_at ? \App\Support\Format::waktu($a->reviewed_at).($a->reviewer ? ', '.$a->reviewer->name : '') : null,
        __('Kode') => $a->code,
    ]);
@endphp
<div>
<x-page :title="__('Daftar Anomali')" :subtitle="__('Periksa yang terbuka dan bertingkat tinggi lebih dulu')" :simulasi="$simulasi ? __('termasuk data simulasi') : null">
    <x-slot name="actions">
        <x-button variant="secondary" :href="route('exports', array_filter(['dataset' => 'anomalies', 'status' => $status, 'severity' => $severity, 'code' => $code]))"><x-icon name="download" class="h-4 w-4" />{{ __('Unduh CSV') }}</x-button>
    </x-slot>

    <x-saring kartu data-masuk class="mb-4" :items="$kartu" model="severity" :active="$severity" :label="__('Saring menurut tingkat')" />

    <div data-masuk class="card" x-data="{ buka: null, klik(e, id) { if (! e.target.closest('a, button:not([aria-controls])') && getSelection().isCollapsed) this.buka = this.buka === id ? null : id } }">
        <x-tabs :items="$tabs" model="status" :active="$status" :label="__('Saring menurut status')" class="mx-3 mt-3" />

        <x-filters :placeholder="__('Cari jenis, mesin, atau SWK')" :active="$filtered">
            <x-select wire:model.live="severity" :label="__('Tingkat')" :all="__('Semua tingkat')" :options="__('label.severity')" class="lg:w-48" />
        </x-filters>

        @if ($types)
            <div class="border-b border-slate-200 p-3">
                <p class="mb-2 text-xs text-slate-600">{{ __('Jenis anomali') }}</p>
                <x-saring :items="$types" model="code" :active="$code" :label="__('Saring menurut jenis anomali')" />
            </div>
        @endif

        @if ($rows->isEmpty())
            @if ($total)
                <x-empty :title="__('Tidak ada anomali yang cocok')">
                    <p>{{ __('Ubah kata kunci atau hapus filter untuk melihat anomali lain.') }}</p>
                    <x-button wire:click="resetFilters" class="mt-4">{{ __('Hapus filter') }}</x-button>
                </x-empty>
            @else
                <x-empty icon="check" :title="__('Tidak ada anomali.')">{{ __('Kejadian yang perlu diperiksa akan muncul di sini.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar Anomali')">
                @foreach ($rows as $r)
                    @php($a = $r['anomali'])
                    @php($bukti = \App\Support\Format::bukti($a->code, $a->detail) ?? $a->code)
                    <tr wire:key="anomali-{{ $a->id }}" class="baris-buka" x-bind:data-terbuka="buka === {{ $a->id }}" x-on:click="klik($event, {{ $a->id }})">
                        <td class="cell-title">
                            <span class="flex flex-wrap items-center gap-x-2">
                                {{-- Satu jenis dipilih: judulnya sudah ada di pilihan jenis, jadi cukup keterangannya. --}}
                                <button type="button" aria-expanded="false" x-bind:aria-expanded="buka === {{ $a->id }}" aria-controls="rincian-{{ $a->id }}" aria-label="{{ $r['jenis'] }}: {{ $bukti }}" class="judul-baris">{{ $code === '' ? $r['jenis'] : $bukti }}</button>
                                @if ($status === '' && $a->status !== 'terbuka')<x-badge>{{ $statuses[$a->status] ?? $a->status }}</x-badge>@endif
                            </span>
                            @if ($code === '')<span class="block text-xs text-slate-600">{{ $bukti }}</span>@endif
                        </td>
                        <td data-label="{{ __('Mesin') }}">
                            @if ($a->device)
                                <a href="{{ route('devices.show', $a->device_id) }}" wire:navigate class="link block w-fit max-lg:py-1">{{ $a->device->swk?->name ?? $a->device->code }}<span class="block text-xs font-normal text-slate-600">{{ $a->device->code }}</span></a>
                            @else
                                {{ __('Perangkat tidak dikenal') }}
                            @endif
                        </td>
                        <td data-label="{{ __('Tingkat') }}"><x-tingkat :severity="$a->severity" /></td>
                        <td class="num" data-label="{{ __('Waktu') }}">{{ \App\Support\Format::waktu($a->created_at) }}</td>
                        <td class="cell-wide num"><x-button variant="secondary" wire:click="edit({{ $a->id }})" aria-label="{{ __('Tinjau') }} {{ $r['jenis'] }}, {{ $a->device?->code }}" class="max-lg:w-full lg:min-h-[36px]">{{ __('Tinjau') }}</x-button></td>
                    </tr>
                    <tr wire:key="rincian-{{ $a->id }}" id="rincian-{{ $a->id }}" x-show="buka === {{ $a->id }}" x-cloak class="baris-rincian">
                        <td colspan="{{ count($columns) }}" class="cell-wide">
                            <div class="muncul space-y-3 py-2">
                                <dl class="grid grid-cols-2 gap-x-6 gap-y-3 lg:grid-cols-4">
                                    @foreach ($rincian($a) as $teks => $nilai)
                                        <div class="min-w-0"><dt class="text-xs text-slate-600">{{ $teks }}</dt><dd class="break-words">{{ $nilai }}</dd></div>
                                    @endforeach
                                </dl>
                                @if ($a->notes)<div><p class="text-xs text-slate-600">{{ __('Catatan peninjau') }}</p><p class="whitespace-pre-line">{{ $a->notes }}</p></div>@endif
                                @if ($a->device)<a href="{{ route('devices.show', $a->device_id) }}" wire:navigate class="link inline-flex min-h-[44px] items-center gap-1 lg:min-h-[32px]">{{ __('Buka detail mesin') }} {{ $a->device->code }}<x-icon name="next" class="h-4 w-4" /></a>@endif
                            </div>
                        </td>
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
