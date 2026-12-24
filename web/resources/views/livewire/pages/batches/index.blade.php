@php
    use App\Support\Format;
@endphp
<div>
<x-page :title="__('Daftar Batch')" :subtitle="__('Gabungan hasil pengangkutan yang siap dijual')">
    @if (auth()->user()->isAdmin())
        <x-slot name="actions">
            <x-button wire:click="create" wire:confirm="{{ __('Buat batch dari semua pengangkutan yang belum dibatch?') }}" wire:loading.attr="disabled"><x-icon name="plus" class="h-4 w-4" />{{ __('Buat Batch') }}</x-button>
        </x-slot>
    @endif

    @error('batch')<x-notice icon="alert" role="alert" class="mb-4">{{ $message }}</x-notice>@enderror

    <div data-masuk class="card">
        @if ($rows->isEmpty())
            <x-empty icon="batch" :title="__('Belum ada batch.')">{{ __('Batch dibuat admin dari pengangkutan yang sudah tercatat.') }}</x-empty>
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar Batch')">
                @foreach ($rows as $r)
                    <tr wire:key="batch-{{ $r['id'] }}">
                        <x-cell-title :title="$r['urut']['kode']" :code="$r['dibuat']" :href="route('batches.show', $r['id'])" />
                        <td class="num" data-label="{{ __('Volume') }}">{{ Format::liter($r['urut']['volume']) }}</td>
                        <td class="num" data-label="{{ __('Pengangkutan') }}">{{ $r['urut']['angkut'] }}</td>
                        <td data-label="{{ __('Status') }}">{{ $r['urut']['status'] }}</td>
                    </tr>
                @endforeach
            </x-table>
            <x-pagination :page="$rows" />
        @endif
    </div>
</x-page>
</div>
