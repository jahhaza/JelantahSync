@props(['name', 'label', 'id' => null, 'type' => 'text', 'hint' => null, 'wajib' => false])
{{-- Satu isian formulir: label, input, petunjuk, dan pesan galat di bawahnya. Slot menggantikan input bawaan, mis. <x-select>. Password mendapat tombol lihat. --}}
@php
    $id ??= $name;
    $galat = $errors->first($name);
    $ket = trim(($hint ? "$id-petunjuk " : '').($galat ? "$id-galat" : '')) ?: null;
    $sandi = $type === 'password';
@endphp
<div {{ $attributes->only(['class', 'wire:key']) }}>
    @if ($slot->isEmpty())
        <label for="{{ $id }}" class="mb-1 block text-xs text-slate-600">{{ $label }}@if ($wajib)<span class="text-red-700" aria-hidden="true"> *</span>@endif</label>
        <div @if ($sandi) x-data="{ lihat: false }" class="relative" @endif>
            <input id="{{ $id }}" name="{{ $id }}" type="{{ $type }}" @if ($sandi) x-bind:type="lihat ? 'text' : 'password'" @endif aria-describedby="{{ $ket }}" aria-invalid="{{ $galat ? 'true' : 'false' }}" @if ($wajib) aria-required="true" @endif
                   {{ $attributes->except(['class', 'wire:key'])->merge(['wire:model' => $name]) }} class="field w-full {{ $sandi ? '!pr-12' : '' }}" />
            @if ($sandi)
                <button type="button" x-on:click="lihat = ! lihat" x-bind:aria-pressed="lihat" aria-pressed="false" aria-label="{{ __('Tampilkan kata sandi') }}" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-lg text-slate-600 hover:text-slate-900 focus-visible:-outline-offset-2 aria-pressed:text-navy-600"><x-icon name="eye" /></button>
            @endif
        </div>
    @else
        <span class="mb-1 block text-xs text-slate-600">{{ $label }}@if ($wajib)<span class="text-red-700" aria-hidden="true"> *</span>@endif</span>
        {{ $slot }}
    @endif
    @if ($hint)<p id="{{ $id }}-petunjuk" class="mt-1 text-xs text-slate-600">{{ $hint }}</p>@endif
    @if ($galat)<p id="{{ $id }}-galat" role="alert" class="mt-1 text-sm text-red-700">{{ $galat }}</p>@endif
</div>
