@props(['warna'])
{{-- Titik warna status + teks, seperti kolom Tingkat di Daftar Anomali. --}}
<span {{ $attributes->class(['flex items-center gap-2 whitespace-nowrap']) }}><span class="h-2.5 w-2.5 shrink-0 rounded-full {{ ['green' => 'bg-status-green', 'yellow' => 'bg-status-yellow', 'red' => 'bg-status-red'][$warna] ?? 'bg-slate-500' }}" aria-hidden="true"></span>{{ $slot }}</span>
