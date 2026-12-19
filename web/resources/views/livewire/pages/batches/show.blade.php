<div class="py-6">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $batch->code }}</h2>
            <a href="{{ route('batches.index') }}" class="text-sm text-indigo-600 hover:underline">{{ __('Daftar') }}</a>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-4 px-6 py-4">
            <p class="text-sm text-gray-700">{{ __('Volume') }}: <strong>{{ number_format($batch->volume_l, 2) }} L</strong> · {{ __('Status') }}: {{ $batch->status }}</p>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-4">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Penjualan Batch') }}</h3>
            </div>
            <div class="px-6 py-4">
                @if ($sale)
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div>
                            <p class="text-xs text-gray-500 uppercase">{{ __('Offtaker') }}</p>
                            <p class="text-sm font-medium text-gray-900">{{ $sale['offtaker'] ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase">{{ __('Harga / liter') }}</p>
                            <p class="text-sm font-medium text-gray-900">Rp {{ number_format($sale['price_per_l'], 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase">{{ __('Total') }}</p>
                            <p class="text-sm font-medium text-gray-900">Rp {{ number_format($sale['total'], 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase">{{ __('Tanggal / Dokumen') }}</p>
                            <p class="text-sm font-medium text-gray-900">{{ $sale['sold_at'] }} · {{ $sale['doc_no'] ?? '-' }}</p>
                        </div>
                    </div>
                @elseif ($canSell)
                    <form wire:submit.prevent="sell" class="grid grid-cols-1 sm:grid-cols-5 gap-4 items-end">
                        <div>
                            <x-input-label for="sale-offtaker" :value="__('Offtaker')" />
                            <select wire:model="offtakerId" id="sale-offtaker" class="mt-1 block w-full border-gray-300 rounded-md text-sm">
                                <option value="">{{ __('Pilih offtaker') }}</option>
                                @foreach ($offtakers as $o)
                                    <option value="{{ $o['id'] }}">{{ $o['name'] }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('offtakerId')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="sale-price" :value="__('Harga / liter')" />
                            <x-text-input wire:model="pricePerL" id="sale-price" type="number" step="0.01" min="0" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('pricePerL')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="sale-sold-at" :value="__('Tanggal jual (opsional)')" />
                            <input type="datetime-local" wire:model="soldAt" id="sale-sold-at" class="mt-1 block w-full border-gray-300 rounded-md text-sm" />
                            <x-input-error :messages="$errors->get('soldAt')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="sale-doc" :value="__('No. Dokumen')" />
                            <x-text-input wire:model="docNo" id="sale-doc" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('docNo')" class="mt-1" />
                        </div>
                        <div>
                            <x-primary-button class="w-full justify-center">{{ __('Jual Batch') }}</x-primary-button>
                        </div>
                        <x-input-error :messages="$errors->get('batch')" class="sm:col-span-5" />
                    </form>
                @else
                    <p class="text-sm text-gray-500">{{ __('Batch belum dijual.') }}</p>
                @endif
            </div>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Rantai Batch') }}</h3>
                <p class="text-xs text-gray-500">{{ __('Batch → pengangkutan → mesin/SWK → setoran → kode pedagang') }}</p>
            </div>
            <div class="px-6 py-4">
                @if (empty($chain))
                    <div class="text-center py-8 text-gray-500">{{ __('Batch belum berisi pengangkutan.') }}</div>
                @else
                    <div class="space-y-3">
                        @foreach ($chain as $row)
                            <div class="border border-gray-200 rounded-lg p-4">
                                <p class="text-sm font-medium text-gray-900">{{ $row['device_code'] }} <span class="text-xs text-gray-500">{{ $row['swk_code'] }}</span></p>
                                <p class="text-xs text-gray-600 mt-1">
                                    {{ __('Diangkut') }}: {{ $row['drained_at'] }} · {{ number_format($row['volume_l'], 2) }} L
                                </p>
                                <p class="text-xs text-gray-600">
                                    {{ __('Setoran') }}: {{ $row['deposits_count'] }} · {{ __('Pedagang') }}: {{ implode(', ', $row['vendor_codes']) ?: '-' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
