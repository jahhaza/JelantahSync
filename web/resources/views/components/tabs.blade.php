@props(['items', 'model', 'active' => null, 'label', 'client' => false, 'rata' => false])
{{-- items: kunci => [teks, jumlah atau null]. Bawaan mengubah properti Livewire $model; client: hanya variabel Alpine $model. rata: tab berbagi lebar penuh dan selalu muat. --}}
<div role="group" aria-label="{{ $label }}" {{ $attributes->merge(['class' => 'tabs '.($rata ? 'tab-rata' : 'w-fit max-w-[calc(100%-24px)] overflow-x-auto [scrollbar-width:none]')]) }}>
    @foreach ($items as $key => [$teks, $jumlah])
        <button type="button" class="tab"
                @if ($client) x-on:click="{{ $model }} = '{{ $key }}'" x-bind:aria-pressed="{{ $model }} === '{{ $key }}'" @else wire:click="$set('{{ $model }}', '{{ $key }}')" @endif
                aria-pressed="{{ (string) $active === (string) $key ? 'true' : 'false' }}">
            {{ $teks }}@if ($jumlah !== null)<span class="font-semibold">{{ $jumlah }}</span>@endif
        </button>
    @endforeach
</div>
