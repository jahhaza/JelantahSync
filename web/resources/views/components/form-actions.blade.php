{{-- Kaki kartu formulir: slot info di kiri, tombol di kanan. --}}
<div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 px-4 py-3">
    <div class="mr-auto text-xs text-slate-600 max-sm:basis-full">{{ $info ?? __('* wajib diisi') }}</div>
    {{ $slot }}
</div>
