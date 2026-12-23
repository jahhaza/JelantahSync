@props(['id', 'label'])
{{-- Popover bawaan browser: tidak terpotong wadah tabel, tertutup dengan Escape atau klik di luar. wire:ignore.self menjaga posisinya saat Livewire memperbarui tabel. --}}
<button type="button" popovertarget="{{ $id }}" aria-label="{{ $label }}" class="btn-ikon h-11 w-11 lg:h-9 lg:w-9">
    <x-icon name="more" />
</button>
<div id="{{ $id }}" popover wire:ignore.self
     x-data="{ pindah(arah) { const isi = [...$root.querySelectorAll('.menu-item')]; isi.at((isi.indexOf(document.activeElement) + arah) % isi.length).focus(); } }"
     x-on:beforetoggle="$event.newState === 'open' && letakPanel($el, $el.previousElementSibling, { tinggi: 220, sisi: 'right' })"
     x-on:toggle="$event.newState === 'open' && $el.querySelector('.menu-item').focus({ preventScroll: true })"
     x-on:keydown.arrow-down.prevent="pindah(1)" x-on:keydown.arrow-up.prevent="pindah(-1)"
     x-on:focusout="$event.relatedTarget && ! $el.contains($event.relatedTarget) && $el.hidePopover()"
     x-on:scroll.window.capture.passive="$el.matches(':popover-open') && $el.hidePopover()"
     class="panel m-0 w-52 p-1">
    {{ $slot }}
</div>
