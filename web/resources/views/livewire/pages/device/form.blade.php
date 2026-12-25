<div>
<x-form-page :title="$isEdit ? __('Ubah Mesin') : __('Tambah Mesin')" :back="route('devices.index')" :edit="$isEdit">
    <x-field name="swk_id" :label="__('SWK')" wajib><x-select wire:model="swk_id" :label="__('SWK')" :all="__('Pilih SWK')" :options="collect($swks)->mapWithKeys(fn ($s) => [$s['id'] => $s['code'].' '.$s['name']])" /></x-field>
    <x-field name="code" :label="__('Kode mesin')" wajib />
    <x-field name="source" :label="__('Sumber data')" wajib><x-select wire:model="source" :label="__('Sumber data')" :options="\App\Models\Device::SOURCES" /></x-field>
    <x-field name="protocol" :label="__('Protokol')" wajib />
    <x-field name="tank_capacity_l" :label="__('Kapasitas tangki (L)')" type="number" step="0.01" min="0" wajib />
    <x-field name="tank_height_cm" :label="__('Tinggi tangki (cm)')" type="number" step="0.01" min="0" wajib />
    <x-field name="status" :label="__('Status operasional')" wajib><x-select wire:model="status" :label="__('Status operasional')" :options="__('label.lifecycle')" /></x-field>
    <x-field name="firmware_version" :label="__('Versi firmware')" />
</x-form-page>
</div>
