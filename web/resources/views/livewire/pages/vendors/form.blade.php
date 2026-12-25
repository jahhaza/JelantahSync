<div>
<x-form-page :title="$isEdit ? __('Ubah Pedagang') : __('Tambah Pedagang')" :back="route('vendors.index')" :edit="$isEdit">
    <x-field name="swk_id" :label="__('SWK')" wajib><x-select wire:model="swk_id" :label="__('SWK')" :all="__('Pilih SWK')" :options="collect($swks)->mapWithKeys(fn ($s) => [$s['id'] => $s['code'].' '.$s['name']])" /></x-field>
    <x-field name="code" :label="__('Kode pedagang')" wajib />
    <x-field name="stall_no" :label="__('No. lapak')" />
    <x-field name="food_type" :label="__('Jenis makanan')" />
    <x-switch wire:model="is_active" :label="__('Aktif')" />
</x-form-page>
</div>
