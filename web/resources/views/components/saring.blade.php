@props(['items', 'model', 'active' => '', 'label', 'kartu' => false])
{{-- Jumlah yang sekaligus filter; tekan lagi untuk melepas. items: kunci => [teks, jumlah, tingkat]. kartu: tiga kartu tingkat, selain itu deretan pil. --}}
<div role="group" aria-label="{{ $label }}" {{ $attributes->class($kartu ? 'grid grid-cols-3 gap-2 sm:gap-4' : 'saring-deret') }}>
    @foreach ($items as $key => [$teks, $jumlah, $severity])
        @php($aktif = $active === $key)
        <button type="button" wire:key="saring-{{ $key }}" wire:click="$set('{{ $model }}', '{{ $aktif ? '' : $key }}')" aria-pressed="{{ $aktif ? 'true' : 'false' }}" class="saring {{ $kartu ? 'saring-kartu' : 'saring-pil' }}">
            @if ($kartu)<x-tingkat :severity="$severity" />@else<x-tingkat :severity="$severity">{{ $teks }}</x-tingkat>@endif
            <span class="saring-angka {{ $jumlah ? '' : 'text-slate-500' }}">{{ \App\Support\Format::angka($jumlah) }}</span>
            @if ($aktif)<x-icon name="close" class="saring-lepas h-4 w-4" />@endif
        </button>
    @endforeach
</div>
