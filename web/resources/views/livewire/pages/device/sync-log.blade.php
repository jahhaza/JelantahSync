@php
    use App\Support\Format;
    use Illuminate\Support\Carbon;

    $waktu = fn (?string $iso) => $iso ? Format::waktu(Carbon::parse($iso)) : '-';
@endphp
<div>
<x-page :title="__('Log Sync')" :subtitle="$device->code.', '.$device->swk?->name" :simulasi="in_array($device->source, ['simulator', 'wokwi'], true) ? __('data mesin ini') : null">
    <x-slot name="stats">
        <x-stats :label="__('Ringkasan sync')" :items="[
            [__('Sync terakhir'), $waktu($summary['last_sync_at']), true],
            [__('Diterima'), Format::angka($summary['accepted_events']), false],
            [__('Ditolak'), $summary['rejected_events'], false],
        ]" />
    </x-slot>
    <x-slot name="actions">
        <x-button variant="secondary" :href="route('devices.show', $device->id)" wire:navigate>{{ __('Detail mesin') }}</x-button>
    </x-slot>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_280px]">
        <div data-masuk class="lg:col-span-2">
            <x-filters :active="$from !== '' || $to !== '' || $status !== '' || $type !== ''">
                <x-filter model="type" :label="__('Tipe')" :options="$filters['type']" />
                <x-filter model="status" :label="__('Status')" :options="$filters['status']" />
                <x-date-range />
            </x-filters>
        </div>

        <div data-masuk class="card">
            @if ($rows->isEmpty())
                <x-empty icon="history" :title="__('Tidak ada event.')">{{ __('Ubah filter, atau tunggu mesin mengirim data.') }}</x-empty>
            @else
                <x-table :columns="$columns" :label="__('Daftar event')">
                    @foreach ($rows as $r)
                        <tr class="baris" wire:key="event-{{ $r['id'] }}">
                            <x-cell-title :title="__('label.event')[$r['type']] ?? $r['type']">
                                @if ($r['source'] !== $device->source)<x-badge>{{ \App\Models\Device::SOURCES[$r['source']] ?? $r['source'] }}</x-badge>@endif
                            </x-cell-title>
                            <td class="num" data-label="{{ __('Nomor data') }}">{{ $r['seq'] }}</td>
                            <td data-label="{{ __('Status') }}"><x-titik :warna="$r['status'] === 'rejected' ? 'red' : 'green'">{{ __('label.ingest')[$r['status']] ?? $r['status'] }}</x-titik></td>
                            <td data-label="{{ __('Alasan') }}">{{ __('label.reject')[$r['reason']] ?? $r['reason'] ?? '-' }}</td>
                            <td class="num" data-label="{{ __('Waktu mesin') }}">{{ $waktu($r['device_ts']) }}</td>
                            <td class="num" data-label="{{ __('Diterima server') }}">{{ $waktu($r['received_at']) }}</td>
                        </tr>
                    @endforeach
                </x-table>
                <x-pagination :page="$rows" />
            @endif
        </div>

        <section data-masuk class="card max-lg:order-first">
            <div class="card-head"><h2>{{ __('Koneksi') }}</h2></div>
            <x-data-list class="py-2" :items="[
                __('Gagal autentikasi') => $summary['auth_failures'],
                __('Data duplikat') => $summary['duplicate_events'],
                __('Data menunggu kirim') => $summary['queue_len'],
                __('IP terakhir') => $summary['last_ip'],
                __('Firmware') => $summary['firmware_version'],
                __('Kekuatan sinyal') => $summary['rssi_last'] === null ? null : $summary['rssi_last'].' dBm',
            ]" />
        </section>
    </div>
</x-page>
</div>
