<div>
<x-form-page :title="$isEdit ? __('Ubah Kartu') : __('Tambah Kartu')" :back="route('cards.index')" :edit="$isEdit">
    <x-field name="uid" :label="__('UID kartu')" wajib :hint="__('Ketik angka dan huruf A-F di kartu, contoh 04A10001. Pembaca kartu belum tersedia.')" class="sm:col-span-2" />
    @if (count($collectors))
        <x-field name="holder_type" :label="__('Pemegang kartu')" wajib><x-select wire:model.live="holder_type" :label="__('Pemegang kartu')" :options="['vendor' => __('Pedagang'), 'collector' => __('Collector (petugas angkut)')]" /></x-field>
    @endif
    @if ($holder_type === 'collector')
        <x-field wire:key="isian-collector" name="collector_id" :label="__('Collector')" wajib><x-select wire:model="collector_id" :label="__('Collector')" :all="__('Pilih collector')" :options="collect($collectors)->mapWithKeys(fn ($c) => [$c['id'] => $c['name'].' ('.$c['email'].')'])" /></x-field>
    @else
        <x-field wire:key="isian-pedagang" name="vendor_id" :label="__('Pedagang')" wajib><x-select wire:model="vendor_id" :label="__('Pedagang')" :all="__('Pilih pedagang')" :options="collect($vendors)->mapWithKeys(fn ($v) => [$v['id'] => $v['code'].' ('.$v['swk_code'].')'])" /></x-field>
    @endif
    <x-switch wire:model="is_active" :label="__('Aktif')" class="sm:col-span-2" />
</x-form-page>
</div>
