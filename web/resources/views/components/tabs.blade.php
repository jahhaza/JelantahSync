@props(['items', 'model', 'active' => null, 'label', 'client' => false])
{{-- items: kunci => [teks, jumlah]. Bawaan mengubah properti Livewire $model; client: hanya variabel Alpine $model. --}}
<div role="group" aria-label="{{ $label }}" {{ $attributes->merge(['class' => 'flex shrink-0 overflow-x-auto border-b border-slate-200 px-2 lg:gap-2']) }}>
    @foreach ($items as $key => [$teks, $jumlah])
        <button type="button" class="tab"
                @if ($client) x-on:click="{{ $model }} = '{{ $key }}'" x-bind:aria-pressed="{{ $model }} === '{{ $key }}'" @else wire:click="$set('{{ $model }}', '{{ $key }}')" @endif
                aria-pressed="{{ (string) $active === (string) $key ? 'true' : 'false' }}">
            {{ $teks }}<span class="tab-count">{{ $jumlah }}</span>
        </button>
    @endforeach
</div>
