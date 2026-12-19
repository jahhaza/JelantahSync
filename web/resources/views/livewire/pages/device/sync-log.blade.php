<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Log Sync') }}: {{ $device->code }}</h2>
            <a href="{{ route('devices.show', $device->id) }}" wire:navigate class="text-sm text-indigo-600 hover:underline">{{ __('Detail Mesin') }}</a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
            <div class="bg-white shadow sm:rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">{{ __('Sinkron terakhir') }}</p>
                <p class="text-sm font-medium">{{ $summary['last_sync_at'] ? \Illuminate\Support\Carbon::parse($summary['last_sync_at'])->timezone(config('jelantahsync.timezone.display'))->format('d M Y H:i') : '-' }}</p>
            </div>
            <div class="bg-white shadow sm:rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">{{ __('Diterima / Ditolak') }}</p>
                <p class="text-sm font-medium">{{ $summary['accepted_events'] }} / {{ $summary['rejected_events'] }}</p>
            </div>
            <div class="bg-white shadow sm:rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">{{ __('Duplikat') }}</p>
                <p class="text-sm font-medium">{{ $summary['duplicate_events'] }}</p>
            </div>
            <div class="bg-white shadow sm:rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">{{ __('Gagal Auth') }}</p>
                <p class="text-sm font-medium">{{ $summary['auth_failures'] }}</p>
            </div>
            <div class="bg-white shadow sm:rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">{{ __('IP Terakhir') }}</p>
                <p class="text-sm font-medium">{{ $summary['last_ip'] ?? '-' }}</p>
            </div>
            <div class="bg-white shadow sm:rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">{{ __('Firmware') }}</p>
                <p class="text-sm font-medium">{{ $summary['firmware_version'] ?? '-' }}</p>
            </div>
            <div class="bg-white shadow sm:rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">{{ __('RSSI') }}</p>
                <p class="text-sm font-medium">{{ $summary['rssi_last'] ?? '-' }}</p>
            </div>
            <div class="bg-white shadow sm:rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">{{ __('Antrian') }}</p>
                <p class="text-sm font-medium">{{ $summary['queue_len'] ?? '-' }}</p>
            </div>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-4">
            <div class="px-6 py-4 border-b border-gray-200 grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                <div>
                    <x-input-label for="sync-from" :value="__('Dari tanggal')" />
                    <input type="date" wire:model.live="from" id="sync-from" class="mt-1 block w-full border-gray-300 rounded-md text-sm" />
                </div>
                <div>
                    <x-input-label for="sync-to" :value="__('Sampai tanggal')" />
                    <input type="date" wire:model.live="to" id="sync-to" class="mt-1 block w-full border-gray-300 rounded-md text-sm" />
                </div>
                <div>
                    <x-input-label for="sync-status" :value="__('Status')" />
                    <select wire:model.live="status" id="sync-status" class="mt-1 block w-full border-gray-300 rounded-md text-sm">
                        <option value="">{{ __('Semua') }}</option>
                        <option value="accepted">{{ __('Diterima') }}</option>
                        <option value="rejected">{{ __('Ditolak') }}</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="sync-type" :value="__('Tipe')" />
                    <select wire:model.live="type" id="sync-type" class="mt-1 block w-full border-gray-300 rounded-md text-sm">
                        <option value="">{{ __('Semua') }}</option>
                        @foreach ($types as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 overflow-x-auto">
                @if (empty($rows))
                    <div class="text-center py-8 text-gray-500">{{ __('Tidak ada event.') }}</div>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Seq') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Tipe') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Alasan') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Waktu Perangkat') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Diterima') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Sumber') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($rows as $r)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $r['seq'] }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $r['type'] }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="px-2 py-0.5 rounded-full text-xs {{ $r['status'] === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">{{ $r['status'] }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600">{{ $r['reason'] ?? '-' }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600">{{ $r['device_ts'] }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600">{{ $r['received_at'] }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600">{{ $r['source'] }} @if ($r['is_simulated'])({{ __('simulasi') }})@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-4 flex items-center justify-between">
                        <button wire:click="setPage({{ $page - 1 }})" @disabled($page <= 1) class="px-3 py-1 border rounded text-xs disabled:opacity-40">{{ __('Sebelumnya') }}</button>
                        <span class="text-xs text-gray-500">{{ __('Halaman') }} {{ $page }} / {{ $lastPage }} · {{ __('Total') }}: {{ $total }}</span>
                        <button wire:click="setPage({{ $page + 1 }})" @disabled($page >= $lastPage) class="px-3 py-1 border rounded text-xs disabled:opacity-40">{{ __('Berikutnya') }}</button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
