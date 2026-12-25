@props(['name', 'label', 'id' => null, 'type' => 'text', 'hint' => null, 'wajib' => false])
{{-- Satu isian formulir: label, input, petunjuk, dan pesan galat di bawahnya. Slot menggantikan input bawaan, mis. <x-select>. Password mendapat tombol lihat. Saat pesan galat muncul, fokus pindah ke isian pertama yang salah. --}}
@php
    $id ??= $name;
    $galat = $errors->first($name);
    $ket = trim(($hint ? "$id-petunjuk " : '').($galat ? "$id-galat" : '')) ?: null;
    $sandi = $type === 'password';
@endphp
<div {{ $attributes->only(['class', 'wire:key']) }} @if ($galat) data-galat @endif>
    @if ($slot->isEmpty())
        <label for="{{ $id }}" class="mb-1 block text-xs text-slate-600">{{ $label }}@if ($wajib)<span class="text-red-700" aria-hidden="true"> *</span>@endif</label>
        <div @if ($sandi) x-data="{ lihat: false }" class="relative" @endif>
            <input id="{{ $id }}" name="{{ $id }}" type="{{ $type }}" @if ($sandi) x-bind:type="lihat ? 'text' : 'password'" @endif aria-describedby="{{ $ket }}" aria-invalid="{{ $galat ? 'true' : 'false' }}" @if ($wajib) aria-required="true" @endif
                   {{ $attributes->except(['class', 'wire:key'])->merge(['wire:model' => $name]) }} class="field w-full {{ $sandi ? '!pr-12' : '' }}" />
            @if ($sandi)
                {{-- Area klik 44 px walau kotaknya 40 px. Latar hover tembus pandang supaya terlihat juga di atas biru isian otomatis browser. --}}
                <button type="button" x-on:click="lihat = ! lihat" x-data="{ get teks() { return this.lihat ? @js(__('Sembunyikan kata sandi')) : @js(__('Tampilkan kata sandi')) } }"
                        x-bind:aria-label="teks" x-bind:title="teks" aria-label="{{ __('Tampilkan kata sandi') }}" title="{{ __('Tampilkan kata sandi') }}" aria-controls="{{ $id }}"
                        class="group absolute right-0.5 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-lg text-navy-800 focus-visible:-outline-offset-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-[inherit] transition-colors group-hover:bg-navy-800/10 group-active:bg-navy-800/20">
                        <x-icon name="eye" class="h-6 w-6" x-show="! lihat" /><x-icon name="eye-off" class="h-6 w-6" x-show="lihat" x-cloak />
                    </span>
                </button>
            @endif
        </div>
    @else
        <span class="mb-1 block text-xs text-slate-600">{{ $label }}@if ($wajib)<span class="text-red-700" aria-hidden="true"> *</span>@endif</span>
        {{ $slot }}
    @endif
    @if ($hint)<p id="{{ $id }}-petunjuk" class="mt-1 text-xs text-slate-600">{{ $hint }}</p>@endif
    @if ($galat)<p id="{{ $id }}-galat" role="alert" x-data x-init="document.querySelector('[data-galat]')?.contains($el) && [...$el.parentElement.querySelectorAll('.field, .pilih')].find((i) => i.checkVisibility())?.focus()" class="mt-1 flex items-start gap-1 text-sm text-red-700"><x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />{{ $galat }}</p>@endif
</div>
