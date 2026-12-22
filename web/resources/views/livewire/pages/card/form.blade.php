<div>
<div class="py-6">
    <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">

        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $isEdit ? __('Ubah Kartu') : __('Tambah Kartu') }}
            </h2>
        </div>
        <form wire:submit.prevent="save" class="space-y-6">
            <div class="bg-white shadow sm:rounded-lg p-6">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="uid" :value="__('UID Kartu').' *'" />
                        <p class="text-xs text-gray-500 mb-2">
                            {{ __('Diketik manual, akan dinormalisasi ke huruf besar hex (contoh 04A10001). Baca reader belum tersedia (HW-05).') }}
                        </p>
                        <x-text-input wire:model="uid" id="uid" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('uid')" class="mt-2" />
                    </div>
                    @if (count($collectors))
                        <div class="sm:col-span-2">
                            <x-input-label for="holder_type" :value="__('Pemegang kartu').' *'" />
                            <select wire:model.live="holder_type" id="holder_type" class="block mt-1 w-full border-gray-300 rounded-md">
                                <option value="vendor">{{ __('Pedagang') }}</option>
                                <option value="collector">{{ __('Collector (petugas angkut)') }}</option>
                            </select>
                            <x-input-error :messages="$errors->get('holder_type')" class="mt-2" />
                        </div>
                    @endif
                    @if ($holder_type === 'collector')
                    <div>
                        <x-input-label for="collector_id" :value="__('Collector').' *'" />
                        <select wire:model="collector_id" id="collector_id" class="block mt-1 w-full border-gray-300 rounded-md">
                            <option value="">{{ __('Pilih collector') }}</option>
                            @foreach ($collectors as $c)
                                <option value="{{ $c['id'] }}">{{ $c['name'] }} ({{ $c['email'] }})</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('collector_id')" class="mt-2" />
                    </div>
                    @else
                    <div>
                        <x-input-label for="vendor_id" :value="__('Pedagang').' *'" />
                        <select wire:model="vendor_id" id="vendor_id" class="block mt-1 w-full border-gray-300 rounded-md">
                            @foreach ($vendors as $v)
                                <option value="{{ $v['id'] }}">{{ $v['swk_code'] }} - {{ $v['code'] }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('vendor_id')" class="mt-2" />
                    </div>
                    @endif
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
