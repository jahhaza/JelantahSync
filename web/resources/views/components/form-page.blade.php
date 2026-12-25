@props(['title', 'back', 'edit' => false])
{{-- Halaman formulir master data: isian dua kolom, tombol di bawah. --}}
<x-page :title="$title">
    <form wire:submit="save" data-masuk class="card max-w-3xl">
        <div class="grid gap-4 p-4 sm:grid-cols-2">{{ $slot }}</div>
        <x-form-actions>
            <x-button variant="secondary" :href="$back" wire:navigate>{{ __('Batal') }}</x-button>
            <x-button type="submit" wire:loading.attr="disabled">{{ $edit ? __('Simpan perubahan') : __('Simpan') }}</x-button>
        </x-form-actions>
    </form>
</x-page>
