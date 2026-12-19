<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Daftar Anomali') }}</h2>
            <a href="{{ route('exports', array_filter(['dataset' => 'anomalies', 'status' => $status, 'severity' => $severity])) }}"
               class="px-3 py-2 bg-gray-800 text-white rounded text-xs font-semibold">CSV</a>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 flex flex-wrap gap-4 items-end">
                <div>
                    <x-input-label for="status-filter" :value="__('Status')" />
                    <select wire:model.live="status" id="status-filter" class="mt-1 border-gray-300 rounded-md text-sm">
                        <option value="">{{ __('Semua') }}</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="severity-filter" :value="__('Tingkat')" />
                    <select wire:model.live="severity" id="severity-filter" class="mt-1 border-gray-300 rounded-md text-sm">
                        <option value="">{{ __('Semua') }}</option>
                        <option value="high">{{ __('Tinggi') }}</option>
                        <option value="medium">{{ __('Sedang') }}</option>
                        <option value="low">{{ __('Rendah') }}</option>
                    </select>
                </div>
            </div>

            <div class="px-6 py-4">
                @if (empty($rows))
                    <div class="text-center py-8 text-gray-500">{{ __('Tidak ada anomali.') }}</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Kode') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Tingkat') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Mesin') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Catatan') }}</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Aksi') }}</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($rows as $a)
                                    <tr>
                                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                            {{ $a['code'] }}
                                            <div class="text-xs text-gray-500">{{ $a['created_at'] }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-700">{{ $a['severity'] }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-700">{{ $a['device_code'] ?? '-' }} <span class="text-xs text-gray-500">{{ $a['swk_code'] }}</span></td>
                                        <td class="px-4 py-3 text-sm">
                                            <span class="px-2 py-0.5 rounded-full text-xs
                                                {{ $a['status'] === 'terbuka' ? 'bg-red-100 text-red-800' : ($a['status'] === 'ditinjau' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800') }}">
                                                {{ __($statuses[$a['status']] ?? $a['status']) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600 max-w-xs truncate">{{ $a['notes'] ?? '-' }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right text-sm">
                                            <button wire:click="edit({{ $a['id'] }})" class="text-indigo-600 hover:text-indigo-900">{{ __('Tinjau') }}</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        @if ($editingId)
            <div class="bg-white shadow sm:rounded-lg overflow-hidden mt-6">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Tinjau Anomali #') }}{{ $editingId }}</h3>
                </div>
                <form wire:submit.prevent="save" class="px-6 py-4 space-y-4">
                    <div>
                        <x-input-label for="new-status" :value="__('Status baru')" />
                        <select wire:model="newStatus" id="new-status" class="mt-1 block border-gray-300 rounded-md text-sm">
                            <option value="terbuka">{{ __('Terbuka') }}</option>
                            <option value="ditinjau">{{ __('Ditinjau') }}</option>
                            <option value="selesai">{{ __('Selesai') }}</option>
                            <option value="ditolak">{{ __('Ditolak') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('newStatus')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="notes" :value="__('Catatan peninjau')" />
                        <textarea wire:model="notes" id="notes" rows="3" class="mt-1 block w-full border-gray-300 rounded-md"></textarea>
                        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                    </div>
                    <div class="flex gap-3 justify-end">
                        <x-secondary-button type="button" wire:click="cancel">{{ __('Batal') }}</x-secondary-button>
                        <x-primary-button>{{ __('Simpan') }}</x-primary-button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>
