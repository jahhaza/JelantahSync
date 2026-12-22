<div>
<div class="py-6">
    <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">

        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $isEdit ? __('Ubah Mesin') : __('Tambah Mesin') }}
            </h2>
        </div>
        <form wire:submit.prevent="save" class="space-y-6">
            <div class="bg-white shadow sm:rounded-lg p-6">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="swk_id" :value="__('SWK').' *'" />
                        <select wire:model="swk_id" id="swk_id" class="block mt-1 w-full border-gray-300 rounded-md">
                            @foreach ($swks as $s)
                                <option value="{{ $s['id'] }}">{{ $s['code'] }} - {{ $s['name'] }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('swk_id')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="code" :value="__('Kode Mesin').' *'" />
                        <x-text-input wire:model="code" id="code" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('code')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="source" :value="__('Sumber Data').' *'" />
                        <select wire:model="source" id="source" class="block mt-1 w-full border-gray-300 rounded-md">
                            @foreach (\App\Models\Device::SOURCES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('source')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="protocol" :value="__('Protokol').' *'" />
                        <x-text-input wire:model="protocol" id="protocol" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('protocol')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="tank_capacity_l" :value="__('Kapasitas Tangki (L)').' *'" />
                        <x-text-input wire:model="tank_capacity_l" id="tank_capacity_l" type="number" step="0.01" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('tank_capacity_l')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="tank_height_cm" :value="__('Tinggi Tangki (cm)').' *'" />
                        <x-text-input wire:model="tank_height_cm" id="tank_height_cm" type="number" step="0.01" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('tank_height_cm')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="status" :value="__('Status').' *'" />
                        <select wire:model="status" id="status" class="block mt-1 w-full border-gray-300 rounded-md">
                            <option value="active">{{ __('Aktif') }}</option>
                            <option value="inactive">{{ __('Nonaktif') }}</option>
                            <option value="maintenance">{{ __('Maintenance') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="firmware_version" :value="__('Versi Firmware').' *'" />
                        <x-text-input wire:model="firmware_version" id="firmware_version" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('firmware_version')" class="mt-2" />
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <x-primary-button>
                    {{ $isEdit ? __('Simpan perubahan') : __('Simpan') }}
                </x-primary-button>
            </div>
        </form>
    </div>
</div>
</div>
