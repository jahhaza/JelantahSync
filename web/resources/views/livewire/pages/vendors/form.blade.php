<div>
<div class="py-6">
    <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">

        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $isEdit ? __('Ubah Pedagang') : __('Tambah Pedagang') }}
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
                        <x-input-label for="code" :value="__('Kode Pedagang').' *'" />
                        <x-text-input wire:model="code" id="code" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('code')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="stall_no" :value="__('No. Tandai')" />
                        <x-text-input wire:model="stall_no" id="stall_no" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('stall_no')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="food_type" :value="__('Jenis Makanan')" />
                        <x-text-input wire:model="food_type" id="food_type" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('food_type')" class="mt-2" />
                    </div>
                    <div class="sm:col-span-2 flex items-center gap-2">
                        <input type="checkbox" wire:model="is_active" id="is_active" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                        <x-input-label for="is_active" :value="__('Aktif')" />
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
