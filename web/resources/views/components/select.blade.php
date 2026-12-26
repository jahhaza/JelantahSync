@props(['label', 'options', 'all' => null, 'panel' => 'w-72'])
@aware(['name' => null, 'wajib' => false])
{{-- Select asli tersembunyi dan memegang nilainya; yang tampil tombol dan panel sendiri (resources/js/panel.js), dengan kotak cari bila pilihannya lebih dari 8. all: teks pilihan kosong, dihilangkan untuk isian yang selalu terisi. panel: lebar daftar pilihan di laptop; di HP selebar tombolnya. --}}
@php
    $model = $attributes->wire('model')->value();
    $semua = ($all === null ? [] : ['' => $all]) + collect($options)->all();
    // Di dalam <x-field>: petunjuk dan pesan galatnya ikut dibacakan. Id yang sedang tidak ada diabaikan browser.
    $ket = $name ? "$name-petunjuk $name-galat" : null;
    $awal = $semua[data_get(\Livewire\Livewire::current(), $model)] ?? $all ?? '';
@endphp
<div x-data="pilihan(@js($model), @js($awal))" {{ $attributes->only('class') }}>
    <select x-ref="asli" aria-label="{{ $label }}" @if ($ket) aria-describedby="{{ $ket }}" aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" @endif @if ($wajib) aria-required="true" @endif {{ $attributes->except('class') }} class="hidden">
        @foreach ($semua as $value => $teks)<option value="{{ $value }}">{{ $teks }}</option>@endforeach
    </select>
    <div wire:ignore>
        <button type="button" x-ref="tombol" popovertarget="pilih-{{ $model }}" aria-haspopup="listbox" @if ($ket) aria-describedby="{{ $ket }}" @endif :aria-expanded="buka" :aria-label="@js($label.': ') + teks"
                x-on:keydown.arrow-down.prevent="$refs.panel.showPopover()" x-on:keydown.arrow-up.prevent="$refs.panel.showPopover()" class="pilih">
            <span class="min-w-0 flex-1 truncate text-left" x-text="teks">{{ $awal }}</span>
            <x-icon name="next" class="pilih-panah h-4 w-4 text-slate-500" />
        </button>
        <div id="pilih-{{ $model }}" popover x-ref="panel" class="panel m-0 {{ $panel }} p-1"
             x-on:beforetoggle="akanBuka($event)" x-on:toggle="buka && terbuka()" x-on:keydown="tekan($event)"
             x-on:focusout="$event.relatedTarget && ! $el.contains($event.relatedTarget) && $el.hidePopover()"
             x-on:scroll.window.capture.passive="buka && ! $el.contains($event.target) && tergulir()">
            @if (count($semua) > 9)
                <div class="relative mb-1 border-b border-slate-200 pb-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-[14px] h-4 w-4 lg:top-3 text-slate-500" />
                    <input type="text" x-ref="cari" x-model="cari" x-on:input="aktif = 0; gulir()" role="combobox" aria-expanded="true" aria-autocomplete="list" autocomplete="off" aria-controls="daftar-{{ $model }}"
                           :aria-activedescendant="hasil.length ? 'daftar-{{ $model }}-' + aktif : null" aria-label="{{ __('Cari') }} {{ $label }}" placeholder="{{ __('Cari') }} {{ $label }}"
                           class="h-11 w-full rounded-lg border-0 bg-transparent pl-9 pr-3 text-base lg:h-10 lg:text-sm placeholder:text-slate-500 focus:ring-2 focus:ring-inset focus:ring-navy-500" />
                </div>
            @endif
            <ul x-ref="daftar" id="daftar-{{ $model }}" role="listbox" tabindex="-1" aria-label="{{ $label }}" :aria-activedescendant="hasil.length ? 'daftar-{{ $model }}-' + aktif : null" class="max-h-72 overflow-y-auto lg:max-h-64 overscroll-contain outline-none">
                <template x-for="(o, i) in hasil" :key="o.nilai">
                    <li role="option" :id="'daftar-{{ $model }}-' + i" :aria-selected="o.nilai === nilai" :data-aktif="i === aktif" x-on:mousemove="aktif = i" x-on:click="pilih(o)" class="pilih-item">
                        <span class="min-w-0 flex-1 truncate" x-text="o.teks"></span>
                        <x-icon name="check" class="pilih-centang h-4 w-4" />
                    </li>
                </template>
            </ul>
            <p x-show="! hasil.length" role="status" class="px-3 py-2 text-sm text-slate-600">{{ __('Tidak ada yang cocok.') }}</p>
        </div>
    </div>
</div>
