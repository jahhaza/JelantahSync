@props(['id', 'title', 'cancel'])
{{-- Dialog bawaan browser. Halaman menampilkannya lewat @if; cancel: method Livewire yang menutupnya. Fokus kembali ke tombol pembuka. --}}
<dialog wire:key="{{ $id }}" wire:ignore.self aria-labelledby="{{ $id }}-judul"
        x-data="{ asal: document.activeElement, init() { this.$el.showModal() }, destroy() { this.asal?.focus() } }"
        x-on:cancel.self.prevent="$wire.{{ $cancel }}()"
        class="panel muncul m-auto w-[calc(100%-32px)] max-w-lg p-0 backdrop:bg-navy-950/50">
    <div class="card-head">
        <h2 id="{{ $id }}-judul">{{ $title }}</h2>
        <button type="button" wire:click="{{ $cancel }}" aria-label="{{ __('Tutup') }}" class="btn-ikon -my-1 -mr-2 h-11 w-11 lg:h-9 lg:w-9"><x-icon name="close" /></button>
    </div>
    <div class="p-4">{{ $slot }}</div>
</dialog>
