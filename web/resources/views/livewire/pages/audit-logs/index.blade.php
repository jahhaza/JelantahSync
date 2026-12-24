<div>
<x-page :title="__('Audit Log')" :subtitle="__('Jejak perubahan data dan akses yang ditolak, waktu dalam WIB')">
    @php($disaring = $search !== '' || $userId !== '' || $action !== '' || $from !== '' || $to !== '')
    <div data-masuk class="card">
        <x-filters :placeholder="__('Cari aksi, detail, pengguna')" :active="$disaring">
            <x-select wire:model.live="userId" :label="__('Pengguna')" :all="__('Semua pengguna')" :options="$users" class="lg:w-44" />
            <x-select wire:model.live="action" :label="__('Aksi')" :all="__('Semua aksi')" :options="$actions" class="lg:w-36" />
            <x-date-range />
        </x-filters>

        @if ($rows->isEmpty())
            <x-empty icon="history" :title="__('Tidak ada log.')">{{ $disaring ? __('Ubah kata kunci atau hapus filter untuk melihat log lain.') : __('Perubahan data dan akses yang ditolak akan tercatat di sini.') }}</x-empty>
        @else
            <x-table :columns="$columns" :label="__('Audit Log')">
                @foreach ($rows as $log)
                    @php($detail = collect($log->detail)->map(fn ($v, $k) => $k.': '.(is_string($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)))->implode(', ') ?: '-')
                    <tr wire:key="log-{{ $log->id }}">
                        <x-cell-title :title="$log->action" :code="$log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : __('Tanpa subjek')" />
                        <td data-label="{{ __('Pengguna') }}">{{ $log->user?->name ?? '-' }}<span class="block text-xs text-slate-600">{{ $log->user ? __('label.role.'.$log->user->role) : '' }}</span></td>
                        <td class="cell-wide text-xs text-slate-600 [overflow-wrap:anywhere] lg:max-w-md" data-label="{{ __('Detail') }}">@if (mb_strlen($detail) > 200)<details><summary class="cursor-pointer max-lg:min-h-[44px]">{{ Str::limit($detail, 160) }} <span class="link">{{ __('Lihat lengkap') }}</span></summary><p class="mt-2">{{ $detail }}</p></details>@else{{ $detail }}@endif</td>
                        <td data-label="{{ __('IP') }}">{{ $log->ip ?? '-' }}</td>
                        <td class="num" data-label="{{ __('Waktu') }}">{{ \App\Support\Format::waktu($log->created_at) }}</td>
                    </tr>
                @endforeach
            </x-table>
            <x-pagination :page="$rows" />
        @endif
    </div>
</x-page>
</div>
