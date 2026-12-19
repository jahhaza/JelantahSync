<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Master Offtaker') }}</h2>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-4">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ $editingId ? __('Ubah Offtaker') : __('Tambah Offtaker') }}</h3>
            </div>
            <form wire:submit.prevent="save" class="px-6 py-4 grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                <div>
                    <x-input-label for="of-name" :value="__('Nama')" />
                    <x-text-input wire:model="name" id="of-name" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="of-price" :value="__('Harga / liter')" />
                    <x-text-input wire:model="price_per_l" id="of-price" type="number" step="0.01" min="0" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('price_per_l')" class="mt-1" />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <x-input-label for="of-lat" :value="__('Lat')" />
                        <x-text-input wire:model="lat" id="of-lat" class="mt-1 block w-full" />
                    </div>
                    <div>
                        <x-input-label for="of-lng" :value="__('Lng')" />
                        <x-text-input wire:model="lng" id="of-lng" class="mt-1 block w-full" />
                    </div>
                </div>
                <div class="flex gap-2">
                    <x-primary-button>{{ $editingId ? __('Simpan') : __('Tambah') }}</x-primary-button>
                    @if ($editingId)
                        <x-secondary-button type="button" wire:click="cancel">{{ __('Batal') }}</x-secondary-button>
                    @endif
                </div>
            </form>
            <x-input-error :messages="$errors->get('lat')" class="px-6 pb-2" />
            <x-input-error :messages="$errors->get('lng')" class="px-6 pb-2" />
            <x-input-error :messages="$errors->get('offtaker')" class="px-6 pb-2" />
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 overflow-x-auto">
                @if (empty($rows))
                    <div class="text-center py-8 text-gray-500">{{ __('Belum ada offtaker.') }}</div>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Nama') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Harga / liter') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Penjualan') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $row['name'] }}</td>
                                    <td class="px-4 py-3 text-sm text-right">{{ $row['price_per_l'] !== null ? 'Rp '.number_format($row['price_per_l'], 0, ',', '.') : '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-right">{{ $row['sales_count'] }}</td>
                                    <td class="px-4 py-3 text-right text-sm space-x-3">
                                        <button wire:click="edit({{ $row['id'] }})" class="text-indigo-600 hover:text-indigo-900">{{ __('Ubah') }}</button>
                                        <button wire:click="destroy({{ $row['id'] }})" wire:confirm="{{ __('Hapus offtaker ini?') }}" class="text-red-600 hover:text-red-900">{{ __('Hapus') }}</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
