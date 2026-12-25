@props(['columns', 'label', 'sort' => '', 'dir' => 'asc'])
{{-- columns: kunci => ['label' => teks, 'num' => rata kanan, 'sort' => false bila tidak bisa disortir]. Pasangan trait SortsAndPaginates. --}}
@php($sortable = array_filter($columns, fn ($c) => $c['sort'] ?? true))
@if ($sortable)
<div class="flex gap-2 border-b border-slate-200 p-3 lg:hidden">
    <x-select wire:model.live="sort" :label="__('Urutkan menurut')" :all="__('Urutan bawaan')" :options="array_map(fn ($c) => __('Urut').': '.$c['label'], $sortable)" class="min-w-0 flex-1" />
    <x-button variant="secondary" wire:click="$set('dir', '{{ $dir === 'asc' ? 'desc' : 'asc' }}')" :disabled="$sort === ''"><x-icon :name="$dir === 'asc' ? 'up' : 'down'" class="h-4 w-4" />{{ $dir === 'asc' ? __('Naik') : __('Turun') }}</x-button>
</div>
@endif
<table class="data-table" aria-label="{{ $label }}" wire:loading.delay.class="opacity-50">
    <thead>
        <tr>
            @foreach ($columns as $key => $c)
                @php($aktif = $sort === $key)
                <th scope="col" @class(['num' => $c['num'] ?? false]) @if (isset($sortable[$key])) aria-sort="{{ $aktif ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}" @endif>
                    @if (isset($sortable[$key]))
                        <button type="button" wire:click="sortBy('{{ $key }}')" class="th-sort {{ $aktif ? 'text-navy-800' : '' }}">{{ $c['label'] }}<x-icon :name="$aktif ? ($dir === 'asc' ? 'up' : 'down') : 'sort'" class="h-3 w-3 {{ $aktif ? '' : 'text-slate-400' }}" /></button>
                    @else
                        <span class="inline-flex min-h-[40px] items-center">{{ $c['label'] }}</span>
                    @endif
                </th>
            @endforeach
        </tr>
    </thead>
    <tbody>{{ $slot }}</tbody>
</table>
