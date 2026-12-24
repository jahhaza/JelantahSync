@php
    use App\Support\Format;

    $admin = auth()->user()->isAdmin();
    $simulasi = in_array($device->source, ['simulator', 'wokwi'], true);
@endphp
<div>
<x-page :title="$device->swk?->name ?? $device->code" :subtitle="$device->code.', '.$device->swk?->code" :simulasi="$simulasi ? __('data mesin ini') : null">
    <x-slot name="stats">
        <x-stats :label="__('Kondisi mesin')" :items="[
            [__('Prediksi penuh'), $state['penuh'], true],
            [__('Sync terakhir'), $state['sync'], false],
        ]" />
    </x-slot>
    <x-slot name="actions">
        <x-button variant="secondary" :href="route('devices.index')" wire:navigate>{{ __('Semua mesin') }}</x-button>
        @if ($admin)
            <x-button variant="secondary" :href="route('devices.edit', $device->id)" wire:navigate><x-icon name="edit" class="h-4 w-4" />{{ __('Ubah') }}</x-button>
        @endif
    </x-slot>

    @if ($shownKey)
        <x-notice icon="alert" role="alert" class="mb-4">
            <p class="font-semibold">{{ __('Kunci perangkat (hanya ditampilkan sekali)') }}</p>
            <p>{{ __('Salin dan simpan sekarang. Setelah halaman dimuat ulang kunci tidak dapat dilihat lagi.') }}</p>
            <div x-data="{ disalin: false }" class="mt-2 flex flex-wrap items-center gap-2">
                <code x-ref="kunci" class="min-w-0 flex-1 select-all break-all rounded-lg border border-navy-300 bg-white px-3 py-2 font-sans">{{ $shownKey }}</code>
                <x-button variant="secondary" x-on:click="navigator.clipboard?.writeText($refs.kunci.textContent).then(() => disalin = true)"><span x-text="disalin ? @js(__('Tersalin')) : @js(__('Salin'))" role="status">{{ __('Salin') }}</span></x-button>
            </div>
        </x-notice>
    @endif

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_360px]">
        <section data-masuk class="card">
            <div class="card-head">
                <div>
                    <h2>{{ __('Isi tangki') }}</h2>
                    <p class="text-xs text-slate-600">{{ __('Sekarang, dan rata-rata per hari selama 7 hari terakhir') }}</p>
                </div>
                <div class="flex items-center gap-4 text-sm">
                    @if ($pct !== null)<x-isi-tangki :pct="$pct" :liter="$state['liter']" />@endif
                    <x-status :status="$condition" />
                </div>
            </div>
            <div class="p-4"><x-level-chart :days="$days" :label="__('Isi tangki 7 hari terakhir')" /></div>
        </section>

        <section data-masuk class="card">
            <x-tabs :items="['detail' => [__('Detail'), null], 'kalibrasi' => [__('Kalibrasi'), null], 'perintah' => [__('Perintah'), null]]" model="activeTab" :active="$activeTab" :label="__('Bagian data mesin')" rata class="mx-3 mt-3" />
            <div wire:key="tab-{{ $activeTab }}" class="muncul">
                @if ($activeTab === 'detail')
                    <x-data-list class="py-2" :items="[
                        __('Sumber data') => $this->sourceLabel(),
                        __('Protokol') => $device->protocol,
                        __('Status operasional') => __('label.lifecycle')[$device->status] ?? $device->status,
                        __('Volume saat ini') => $state['liter'].' '.__('dari').' '.Format::liter($device->tank_capacity_l, 0),
                        __('Firmware') => $device->firmware_version,
                        __('Kekuatan sinyal') => $device->rssi_last === null ? null : $device->rssi_last.' dBm',
                        __('Data menunggu kirim') => $device->last_queue_len,
                    ]" />
                    <div class="grid gap-2 border-t border-slate-200 p-3 sm:grid-cols-2">
                        <x-button variant="secondary" :href="route('devices.sync-log', $device->id)" wire:navigate><x-icon name="history" class="h-4 w-4" />{{ __('Log Sync') }}</x-button>
                        <x-button variant="secondary" :href="route('anomalies.index', ['cari' => $device->code])" wire:navigate><x-icon name="alert" class="h-4 w-4" />{{ __('Anomali') }}</x-button>
                        @if ($admin)
                            <x-button variant="danger" wire:click="rotateKey" data-yakin="{{ __('Rotasi kunci perangkat?') }}" data-yakin-isi="{{ __('Kunci lama langsung tidak berlaku. Mesin baru bisa mengirim data lagi setelah kunci barunya dipasang.') }}" data-yakin-tombol="{{ __('Rotasi kunci') }}" data-yakin-bahaya class="sm:col-span-2">{{ __('Rotasi kunci perangkat') }}</x-button>
                        @endif
                    </div>
                @else
                    @php($kalibrasi = $activeTab === 'kalibrasi')
                    <x-empty :icon="$kalibrasi ? 'layers' : 'device'" :title="__('Menunggu integrasi perangkat fisik')">
                        <p>{{ $kalibrasi ? __('Kalibrasi sensor bisa dijalankan setelah mesin fisik terhubung.') : __('Perintah jarak jauh bisa dikirim setelah mesin fisik terhubung.') }}</p>
                        <x-button variant="secondary" disabled class="mt-4">{{ $kalibrasi ? __('Mulai kalibrasi') : __('Kirim perintah') }}</x-button>
                    </x-empty>
                @endif
            </div>
        </section>
    </div>
</x-page>
</div>
