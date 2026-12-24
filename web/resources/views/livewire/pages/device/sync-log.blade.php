@php
    use App\Support\Format;
    use Illuminate\Support\Carbon;

    $waktu = fn (?string $iso) => $iso ? Format::waktu(Carbon::parse($iso)) : '-';
@endphp
<div>
<x-page :title="__('Log Sync')" :subtitle="$device->code.', '.$device->swk?->name" :simulasi="in_array($device->source, ['simulator', 'wokwi'], true) ? __('data mesin ini') : null">
    <x-slot name="stats">
        <x-stats :label="__('Ringkasan sync')" :items="[
            [__('Sinkron terakhir'), $waktu($summary['last_sync_at']), true],
            [__('Diterima'), Format::angka($summary['accepted_events']), false],
            [__('Ditolak'), $summary['rejected_events'], false],
        ]" />
    </x-slot>
    <x-slot name="actions">
        <x-button variant="secondary" :href="route('devices.show', $device->id)" wire:navigate>{{ __('Detail Mesin') }}</x-button>
    </x-slot>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_280px]">
        <div data-masuk class="card">
            <x-filters :active="$from !== '' || $to !== '' || $status !== '' || $type !== ''">
                <x-date-range />
                <x-select wire:model.live="status" :label="__('Status')" :all="__('Semua status')" :options="__('label.ingest')" class="lg:w-40" />
                <x-select wire:model.live="type" :label="__('Tipe')" :all="__('Semua tipe')" :options="__('label.event')" class="lg:w-40" />
            </x-filters>

            @if ($rows->isEmpty())
                <x-empty icon="history" :title="__('Tidak ada event.')">{{ __('Ubah filter, atau tunggu mesin mengirim data.') }}</x-empty>
            @else
                <x-table :columns="$columns" :label="__('Daftar event')">
                    @foreach ($rows as $r)
                        <tr wire:key="event-{{ $r['id'] }}">
                            <x-cell-title :title="__('label.event')[$r['type']] ?? $r['type']" :code="'#'.$r['seq']" />
                            <td data-label="{{ __('Status') }}"><x-badge :tone="$r['status'] === 'rejected' ? 'red' : 'green'" :icon="$r['status'] === 'rejected' ? 'alert' : 'check'">{{ __('label.ingest')[$r['status']] ?? $r['status'] }}</x-badge></td>
                            <td data-label="{{ __('Alasan') }}">{{ $r['reason'] ?? '-' }}</td>
                            <td data-label="{{ __('Sumber') }}">{{ \App\Models\Device::SOURCES[$r['source']] ?? $r['source'] }}</td>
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
