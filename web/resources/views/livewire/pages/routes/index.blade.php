@php
    use App\Support\Format;

    $today = now(config('jelantahsync.timezone.display'))->toDateString();
@endphp
<div>
<x-page :title="__('Rencana Angkut')" :simulasi="$simulasi ? __('termasuk data simulasi') : null">
    @if (auth()->user()->isAdmin())
        <div data-masuk class="mb-4 flex justify-end"><x-button wire:click="create" :data-yakin="$hariIni ? __('Buat rencana lagi?') : null" :data-yakin-isi="$hariIni ? __('Hari ini sudah ada').' '.$hariIni.' '.__('rencana angkut. Collector akan memakai yang terbaru.') : null" :data-yakin-tombol="$hariIni ? __('Buat rencana') : null" wire:loading.attr="disabled"><x-icon name="plus" class="h-4 w-4" /><span wire:loading.remove wire:target="create">{{ __('Buat rencana') }}</span><span wire:loading wire:target="create">{{ __('Menghitung rute...') }}</span></x-button></div>
    @endif

    <div data-masuk class="card">
        @if ($rows->isEmpty())
            <x-empty icon="truck" :title="__('Belum ada rencana angkut.')">{{ auth()->user()->isAdmin() ? __('Tekan Buat rencana untuk menyusun rute dari mesin yang perlu diangkut.') : __('Rencana dibuat oleh admin DISKOP dan akan muncul di sini.') }}</x-empty>
        @else
            <x-table :columns="$columns" :sort="$sort" :dir="$dir" :label="__('Daftar rencana angkut')">
                @foreach ($rows as $r)
                    <tr class="baris" wire:key="rute-{{ $r['id'] }}">
                        <x-cell-title :title="$r['date']?->translatedFormat('l, j F Y')" :href="route('routes.show', $r['id'])">
                            @if ($r['date']?->toDateString() === $today)<strong class="font-semibold text-navy-700">{{ __('Hari ini') }}</strong>@endif
                        </x-cell-title>
                        <td data-label="{{ __('Rencana') }}">#{{ $r['id'] }}</td>
                        <td class="num" data-label="{{ __('Diangkut') }}">{{ $r['picked'] }}/{{ $r['stops'] }}</td>
                        <td class="num" data-label="{{ __('Jarak') }}">{{ $r['urut']['jarak'] ? Format::angka($r['urut']['jarak'] / 1000, 1).' km' : '-' }}</td>
                        <td class="num" data-label="{{ __('Hemat jarak') }}">{{ Format::persen($r['urut']['hemat'], 1) }}</td>
                        <td class="cell-menu num">
                            <x-row-menu id="menu-rencana-{{ $r['id'] }}" :label="__('Aksi untuk rencana').' #'.$r['id']">
                                <a href="{{ route('routes.show', $r['id']) }}" wire:navigate class="menu-item"><x-icon name="next" class="h-4 w-4" />{{ __('Lihat detail') }}</a>
                            </x-row-menu>
                        </td>
                    </tr>
                    @if ($r['warnings'])
                        <tr wire:key="catatan-{{ $r['id'] }}" class="hover:!bg-transparent"><td colspan="{{ count($columns) }}" class="cell-wide text-slate-600">{{ __('Catatan rencana') }} #{{ $r['id'] }}: {{ implode(' ', $r['warnings']) }}</td></tr>
                    @endif
                @endforeach
            </x-table>
            <x-pagination :page="$rows" />
        @endif
    </div>
</x-page>
</div>
