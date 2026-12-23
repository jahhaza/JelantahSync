@props(['items', 'model', 'active' => null, 'label', 'client' => false, 'rata' => false])
{{-- items: kunci => [teks, jumlah]. Bawaan mengubah properti Livewire $model; client: hanya variabel Alpine $model. rata: kolom berbagi lebar, jumlah di atas teks, selalu muat. --}}
<div role="group" aria-label="{{ $label }}" {{ $attributes->merge(['class' => ($rata ? 'tab-rata' : 'flex overflow-x-auto overflow-y-hidden px-2 [scrollbar-width:none] lg:gap-2').' shrink-0 border-b border-slate-200']) }}>
    @foreach ($items as $key => [$teks, $jumlah])
        <button type="button" class="tab"
                @if ($client) x-on:click="{{ $model }} = '{{ $key }}'" x-bind:aria-pressed="{{ $model }} === '{{ $key }}'" @else wire:click="$set('{{ $model }}', '{{ $key }}')" @endif
                aria-pressed="{{ (string) $active === (string) $key ? 'true' : 'false' }}">
            {{ $teks }}<span class="tab-count">{{ $jumlah }}</span>
        </button>
    @endforeach
</div>
