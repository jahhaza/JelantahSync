<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $isEdit ? __('Ubah SWK') : __('Tambah SWK') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <form wire:submit.prevent="save" class="space-y-6">
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="code" :value="__('Kode SWK')" />
                            <x-text-input wire:model="code" id="code" type="text" required class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('code')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="name" :value="__('Nama SWK')" />
                            <x-text-input wire:model="name" id="name" type="text" required class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="address" :value="__('Alamat')" />
                            <x-text-input wire:model="address" id="address" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('address')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="district" :value="__('Distrik')" />
                            <x-text-input wire:model="district" id="district" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('district')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="active_stalls" :value="__('Aktif Stalls')" />
                            <x-text-input wire:model="active_stalls" id="active_stalls" type="number" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('active_stalls')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="open_hours" :value="__('Jam Buka')" />
                            <x-text-input wire:model="open_hours" id="open_hours" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('open_hours')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="signal_quality" :value="__('Kualitas Sinyal')" />
                            <x-text-input wire:model="signal_quality" id="signal_quality" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('signal_quality')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="data_source" :value="__('Sumber Data')" />
                            <x-text-input wire:model="data_source" id="data_source" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('data_source')" class="mt-2" />
                        </div>
                        <div class="sm:col-span-2 flex items-center gap-2">
                            <input type="checkbox" wire:model="is_active" id="is_active" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                            <x-input-label for="is_active" :value="__('Aktif')" />
                        </div>
                    </div>
                </div>

                <!-- Pilih koordinat di peta -->
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('Pilih koordinat di peta') }}</h3>
                    <div id="swk-map" style="height: 340px; width: 100%; border: 1px solid #ddd; border-radius: 8px;"></div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 mt-3">
                        <div>
                            <x-input-label for="lat" :value="__('Latitude (klik peta untuk isi)')" />
                            <x-text-input wire:model.lazy="lat" id="lat" type="number" step="any" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('lat')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="lng" :value="__('Longitude (klik peta untuk isi)')" />
                            <x-text-input wire:model.lazy="lng" id="lng" type="number" step="any" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('lng')" class="mt-2" />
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

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            const map = L.map('swk-map').setView([-7.2575, 112.7521], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19,
            }).addTo(map);

            const latInput = document.getElementById('lat');
            const lngInput = document.getElementById('lng');
            const initLat = latInput ? parseFloat(latInput.value) : null;
            const initLng = lngInput ? parseFloat(lngInput.value) : null;
            let marker = null;

            if (initLat && initLng) {
                map.setView([initLat, initLng], 15);
                marker = L.marker([initLat, initLng]).addTo(map);
            }

            map.on('click', function (e) {
                latInput.value = e.latlng.lat.toFixed(6);
                lngInput.value = e.latlng.lng.toFixed(6);
                if (marker) {
                    marker.setLatLng(e.latlng);
                } else {
                    marker = L.marker(e.latlng).addTo(map);
                }
                map.panTo(e.latlng);
            });
        })();
    </script>
</x-app-layout>
