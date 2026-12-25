@props(['on'])
{{-- Konfirmasi singkat di samping tombol simpan. --}}
<p role="status" x-data="{ shown: false, timeout: null }"
   x-init="@this.on('{{ $on }}', () => { clearTimeout(timeout); shown = true; timeout = setTimeout(() => { shown = false }, 4000); })"
   class="text-sm font-medium text-slate-700"><span x-show="shown" x-cloak x-transition.opacity.duration.250ms class="flex items-center gap-1"><x-icon name="check" class="h-4 w-4" />{{ $slot }}</span></p>
