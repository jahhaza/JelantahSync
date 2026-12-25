@props(['severity'])
{{-- Titik warna tingkat anomali + teks. Kuningnya lebih terang dari status-yellow supaya tidak mirip merah pada titik sekecil ini. --}}
<span class="flex items-center gap-2 whitespace-nowrap"><span class="h-2.5 w-2.5 shrink-0 rounded-full {{ ['high' => 'bg-status-red', 'medium' => 'bg-amber-600'][$severity] ?? 'bg-slate-500' }}" aria-hidden="true"></span>{{ __('label.severity')[$severity] ?? $severity }}</span>
