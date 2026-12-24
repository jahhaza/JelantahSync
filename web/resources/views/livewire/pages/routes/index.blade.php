@php
    use App\Support\Format;

    $today = now(config('jelantahsync.timezone.display'))->toDateString();
@endphp
<div>
<x-page :title="__('Rencana Angkut')" :subtitle="auth()->user()->role === 'collector' ? __('Rencana hari ini dan yang pernah Anda angkut') : __('Urutan pengambilan harian untuk collector')" :simulasi="$simulasi ? __('termasuk data simulasi') : null">
    @if (auth()->user()->isAdmin())
        <x-slot name="actions">
            <x-button wire:click="create" :wire:confirm="$hariIni ? __('Hari ini sudah ada').' '.$hariIni.' '.__('rencana angkut. Buat lagi? Collector akan memakai yang terbaru.') : null" wire:loading.attr="disabled">
                <x-icon name="plus" class="h-4 w-4" /><span wire:loading.remove wire:target="create">{{ __('Buat Rencana') }}</span><span wire:loading wire:target="create">{{ __('Menghitung rute...') }}</span>
            </x-button>
        </x-slot>
    @endif

    <div data-masuk class="card">
        @if ($rows->isEmpty())
            <x-empty icon="truck" :title="__('Belum ada rencana angkut.')">{{ auth()->user()->isAdmin() ? __('Tekan Buat Rencana untuk menyusun rute dari mesin yang perlu diangkut.') : __('Rencana dibuat oleh admin DISKOP dan akan muncul di sini.') }}</x-empty>
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar rencana angkut')">
                @foreach ($rows as $r)
                    <tr wire:key="rute-{{ $r['id'] }}">
                        <x-cell-title :title="$r['date']?->translatedFormat('l, j F Y')" :code="__('Rencana').' #'.$r['id']" :href="route('routes.show', $r['id'])">
                            @if ($r['date']?->toDateString() === $today)<strong class="font-semibold text-navy-700">{{ __('Hari ini') }}</strong>@endif
                        </x-cell-title>
                        <td class="num" data-label="{{ __('Diangkut') }}">{{ $r['picked'] }}/{{ $r['stops'] }}</td>
                        <td class="num" data-label="{{ __('Jarak') }}">{{ $r['urut']['jarak'] ? Format::angka($r['urut']['jarak'] / 1000, 1).' km' : '-' }}</td>
                        <td class="num" data-label="{{ __('Hemat jarak') }}">{{ Format::persen($r['urut']['hemat'], 1) }}</td>
                        <td class="cell-wide num"><x-button variant="secondary" :href="route('routes.show', $r['id'])" wire:navigate class="max-lg:w-full lg:min-h-[36px]">{{ __('Lihat detail') }}<x-icon name="next" class="h-4 w-4" /></x-button></td>
                    </tr>
                    @if ($r['warnings'])
                        <tr wire:key="catatan-{{ $r['id'] }}" class="hover:!bg-transparent"><td colspan="5" class="cell-wide text-slate-600">{{ __('Catatan rencana') }} #{{ $r['id'] }}: {{ implode(' ', $r['warnings']) }}</td></tr>
                    @endif
                @endforeach
            </x-table>
            <x-pagination :page="$rows" />
        @endif
    </div>
</x-page>
</div>
