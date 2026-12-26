@php
    $filtered = $status !== '' || $search !== '' || $severity !== '' || $code !== '';
    // Hanya yang tersimpan pada anomali itu dan belum ada di barisnya; baris tanpa nilai tidak ditampilkan.
    $rincian = fn ($a) => \App\Support\Format::rincian($a->detail) + array_filter([
        __('Pedagang') => $a->vendor && auth()->user()->can('view', $a->vendor) ? "{$a->vendor->name} ({$a->vendor->code})" : null,
        __('Ditinjau') => $a->reviewed_at ? \App\Support\Format::waktu($a->reviewed_at).($a->reviewer ? ', '.$a->reviewer->name : '') : null,
        __('Kode anomali') => $a->code,
        __('Catatan peninjau') => $a->notes,
    ]);
@endphp
<div>
<x-page :title="__('Daftar Anomali')">
    <div data-masuk class="mb-4">
        <x-filters :placeholder="__('Cari jenis, mesin, atau SWK')" :active="$filtered">
            <x-slot name="aksi">
                <x-button variant="secondary" :href="route('exports', array_filter(['dataset' => 'anomalies', 'status' => $status, 'severity' => $severity, 'code' => $code]))"><x-icon name="download" class="h-4 w-4" /><span class="max-sm:sr-only">{{ __('Unduh CSV') }}</span></x-button>
            </x-slot>
            @foreach (['code' => [__('Jenis'), 'lg:w-80'], 'severity' => [__('Tingkat'), 'lg:w-36'], 'status' => [__('Status'), 'lg:w-36']] as $model => [$label, $lebar])
                <div wire:key="saring-{{ $model }}" class="flex items-center gap-2">
                    <span aria-hidden="true" class="w-12 shrink-0 text-xs text-slate-600 lg:w-auto">{{ $label }}</span>
                    <x-select wire:model.live="{{ $model }}" :label="$label" :options="$filters[$model]" panel="w-80" class="min-w-0 flex-1 {{ $lebar }}" />
                </div>
            @endforeach
        </x-filters>
    </div>

    <div data-masuk class="card" x-data="{ buka: null, klik(e, id) { if (! e.target.closest('a, [popover], button:not([aria-controls])') && getSelection().isCollapsed) this.buka = this.buka === id ? null : id } }">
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
                    @php($bukti = \App\Support\Format::bukti($a->code, $a->detail) ?? '-')
                    @php($kode = $a->device?->code ?? '-')
                    <tr wire:key="anomali-{{ $a->id }}" class="baris-buka" x-bind:data-terbuka="buka === {{ $a->id }}" x-on:click="klik($event, {{ $a->id }})">
                        <td class="cell-title"><button type="button" aria-expanded="false" x-bind:aria-expanded="buka === {{ $a->id }}" aria-controls="rincian-{{ $a->id }}" class="judul-baris">{{ $r['jenis'] }}</button></td>
                        <td class="cell-wide cell-susut {{ $bukti === '-' ? 'cell-sembunyi' : 'cell-polos' }}" data-label="{{ __('Keterangan') }}" title="{{ $bukti }}">{{ $bukti }}</td>
                        <td class="cell-polos" data-label="{{ __('SWK') }}">
                            @if ($a->device)
                                <a href="{{ route('devices.show', $a->device_id) }}" wire:navigate class="link block w-fit underline max-lg:-my-3 max-lg:py-3">{{ $a->device->swk?->name ?? $kode }}</a>
                            @else
                                {{ __('Perangkat tidak dikenal') }}
                            @endif
                        </td>
                        <td class="cell-polos" data-label="{{ __('Kode mesin') }}">{{ $kode }}</td>
                        <td class="cell-polos" data-label="{{ __('Tingkat') }}"><x-tingkat :severity="$a->severity" /></td>
                        <td class="cell-polos" data-label="{{ __('Status') }}">{{ $statuses[$a->status] ?? $a->status }}</td>
                        <td class="num cell-kode" data-label="{{ __('Waktu') }}">{{ \App\Support\Format::waktu($a->created_at) }}</td>
                        <td class="cell-menu num">
                            <x-row-menu id="menu-anomali-{{ $a->id }}" :label="__('Aksi untuk').' '.$r['jenis'].', '.$kode">
                                {{-- Menu ditutup dulu, supaya fokus kembali ke tombol titik tiga setelah dialog selesai. --}}
                                <button type="button" popovertarget="menu-anomali-{{ $a->id }}" popovertargetaction="hide" wire:click="edit({{ $a->id }})" class="menu-item"><x-icon name="edit" class="h-4 w-4" />{{ __('Tinjau') }}</button>
                                @if ($a->device)<a href="{{ route('devices.show', $a->device_id) }}" wire:navigate class="menu-item"><x-icon name="device" class="h-4 w-4" />{{ __('Lihat mesin') }}</a>@endif
                            </x-row-menu>
                        </td>
                    </tr>
                    <tr wire:key="rincian-{{ $a->id }}" id="rincian-{{ $a->id }}" x-show="buka === {{ $a->id }}" x-cloak class="baris-rincian">
                        <td colspan="{{ count($columns) }}" class="cell-wide">
                            <dl class="muncul grid grid-cols-2 gap-x-6 gap-y-3 py-2 lg:grid-cols-4">
                                @foreach ($rincian($a) as $teks => $nilai)
                                    <div class="min-w-0"><dt class="text-xs text-slate-600">{{ $teks }}</dt><dd class="whitespace-pre-line break-words">{{ $nilai }}</dd></div>
                                @endforeach
                            </dl>
                        </td>
                    </tr>
                @endforeach
            </x-table>
            <x-pagination :page="$rows">
                <span aria-hidden="true">{{ __('Tampilkan') }}</span>
                <x-select wire:model.live="tampil" :label="__('Tampilkan baris per halaman')" :options="[10 => '10', 25 => '25', 50 => '50']" panel="w-24" class="w-20" />
            </x-pagination>
        @endif
    </div>

    @if ($editing)
        <x-dialog id="tinjau-{{ $editing->id }}" :title="__('label.anomaly.'.$editing->code)" cancel="cancel">
            <form wire:submit="save" class="space-y-4">
                <p class="text-xs text-slate-600">{{ $editing->device ? ($editing->device->swk?->name ?? '').' ('.$editing->device->code.')' : __('Perangkat tidak dikenal') }}, {{ \App\Support\Format::waktu($editing->created_at) }} WIB</p>
                <x-notice icon="alert"><strong class="font-medium">{{ __('Yang tercatat') }}:</strong> {{ \App\Support\Format::bukti($editing->code, $editing->detail) ?? __('tidak ada rincian') }}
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
