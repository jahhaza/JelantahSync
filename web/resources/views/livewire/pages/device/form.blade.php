<div>
<x-form-page :title="$isEdit ? __('Ubah Mesin') : __('Tambah Mesin')" :back="route('devices.index')" :edit="$isEdit">
    <x-field name="swk_id" :label="__('SWK')" wajib><x-select wire:model="swk_id" :label="__('SWK')" :all="__('Pilih SWK')" :options="collect($swks)->mapWithKeys(fn ($s) => [$s['id'] => $s['code'].' '.$s['name']])" /></x-field>
    <x-field name="code" :label="__('Kode Mesin')" wajib />
    <x-field name="source" :label="__('Sumber Data')" wajib><x-select wire:model="source" :label="__('Sumber Data')" :options="\App\Models\Device::SOURCES" /></x-field>
    <x-field name="protocol" :label="__('Protokol')" wajib />
    <x-field name="tank_capacity_l" :label="__('Kapasitas Tangki (L)')" type="number" step="0.01" min="0" wajib />
    <x-field name="tank_height_cm" :label="__('Tinggi Tangki (cm)')" type="number" step="0.01" min="0" wajib />
    <x-field name="status" :label="__('Status')" wajib><x-select wire:model="status" :label="__('Status')" :options="__('label.lifecycle')" /></x-field>
    <x-field name="firmware_version" :label="__('Versi Firmware')" />
</x-form-page>
</div>
