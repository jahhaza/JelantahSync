@php
    use App\Support\Format;

    $disaring = $search !== '' || $userId !== '' || $action !== '' || $from !== '' || $to !== '';
@endphp
<div>
<x-page :title="__('Audit Log')">
    <div data-masuk class="mb-4">
        <x-filters :placeholder="__('Cari isi atau pengguna')" :active="$disaring">
            <x-filter model="action" :label="__('Kejadian')" :options="$filters['action']" lebar="lg:w-56" />
            <x-filter model="userId" :label="__('Pengguna')" :options="$filters['userId']" lebar="lg:w-56" />
            <x-date-range />
        </x-filters>
    </div>

    <div data-masuk class="card" x-data="{ buka: null, klik(e, id) { if (! e.target.closest('a, [popover], button:not([aria-controls])') && getSelection().isCollapsed) this.buka = this.buka === id ? null : id } }">
        @if ($rows->isEmpty())
            @if ($disaring)
                <x-empty :title="__('Tidak ada log yang cocok')">
                    <p>{{ __('Ubah kata kunci atau hapus filter untuk melihat log lain.') }}</p>
                    <x-button wire:click="resetFilters" class="mt-4">{{ __('Hapus filter') }}</x-button>
                </x-empty>
            @else
                <x-empty icon="history" :title="__('Tidak ada log.')">{{ __('Perubahan data dan akses yang ditolak akan tercatat di sini.') }}</x-empty>
            @endif
        @else
            <x-table :columns="$columns" :label="__('Audit Log')">
                @foreach ($rows as $log)
                    @php($rincian = Format::rincianAudit($log->detail))
                    @php($ringkas = collect($rincian)->map(fn ($v, $k) => $k.': '.$v)->implode(', ') ?: '-')
                    <tr wire:key="log-{{ $log->id }}" class="baris-buka" x-bind:data-terbuka="buka === {{ $log->id }}" x-on:click="klik($event, {{ $log->id }})">
                        <td class="cell-title"><button type="button" aria-expanded="false" x-bind:aria-expanded="buka === {{ $log->id }}" aria-controls="rincian-{{ $log->id }}" class="judul-baris max-lg:-my-3 max-lg:py-3">{{ Format::aksi($log->action) }}</button></td>
                        <td class="cell-kode" data-label="{{ __('Nomor data') }}">{{ $log->subject_type ? '#'.$log->subject_id : '-' }}</td>
                        <td class="cell-wide cell-susut cell-sembunyi" data-label="{{ __('Rincian') }}">{{ \Illuminate\Support\Str::limit($ringkas, 160) }}</td>
                        <td data-label="{{ __('Pengguna') }}">{{ $log->user?->name ?? '-' }}</td>
                        <td data-label="{{ __('Peran') }}">{{ $log->user ? __('label.role')[$log->user->role] ?? $log->user->role : '-' }}</td>
                        <td data-label="{{ __('IP') }}">{{ $log->ip ?? '-' }}</td>
                        <td class="num" data-label="{{ __('Waktu') }}">{{ Format::waktu($log->created_at) }}</td>
                    </tr>
                    <tr wire:key="rincian-{{ $log->id }}" id="rincian-{{ $log->id }}" x-show="buka === {{ $log->id }}" x-cloak class="baris-rincian">
                        <td colspan="{{ count($columns) }}" class="cell-wide">
                            <dl class="muncul grid grid-cols-2 gap-x-6 gap-y-3 py-2 lg:grid-cols-4">
                                @foreach ([__('Kode kejadian') => $log->action] + $rincian as $teks => $nilai)
                                    <div class="min-w-0"><dt class="text-xs text-slate-600">{{ $teks }}</dt><dd class="break-words">{{ $nilai }}</dd></div>
                                @endforeach
                            </dl>
                        </td>
                    </tr>
                @endforeach
            </x-table>
            <x-pagination :page="$rows" />
        @endif
    </div>
</x-page>
</div>
