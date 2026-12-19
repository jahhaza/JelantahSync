<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Audit Log') }}</h2>
            <span class="text-sm text-gray-500">{{ __('Total') }}: {{ $total }}</span>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-4">
            <div class="px-6 py-4 border-b border-gray-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <div>
                    <x-input-label for="audit-user" :value="__('Pengguna')" />
                    <select wire:model.live="userId" id="audit-user" class="mt-1 block w-full border-gray-300 rounded-md text-sm">
                        <option value="">{{ __('Semua') }}</option>
                        @foreach ($users as $u)
                            <option value="{{ $u['id'] }}">{{ $u['name'] }} ({{ $u['role'] }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="audit-action" :value="__('Aksi')" />
                    <select wire:model.live="action" id="audit-action" class="mt-1 block w-full border-gray-300 rounded-md text-sm">
                        <option value="">{{ __('Semua') }}</option>
                        @foreach ($actions as $a)
                            <option value="{{ $a }}">{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="audit-q" :value="__('Teks')" />
                    <x-text-input wire:model.live.debounce.400ms="q" id="audit-q" class="mt-1 block w-full" placeholder="{{ __('Cari aksi/detail/pengguna') }}" />
                </div>
                <div>
                    <x-input-label for="audit-from" :value="__('Dari tanggal')" />
                    <input type="date" wire:model.live="from" id="audit-from" class="mt-1 block w-full border-gray-300 rounded-md text-sm" />
                </div>
                <div>
                    <x-input-label for="audit-to" :value="__('Sampai tanggal')" />
                    <input type="date" wire:model.live="to" id="audit-to" class="mt-1 block w-full border-gray-300 rounded-md text-sm" />
                </div>
            </div>
            <div class="px-6 py-2 flex justify-end">
                <button wire:click="resetFilters" type="button" class="text-xs text-indigo-600 hover:underline">{{ __('Reset filter') }}</button>
            </div>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 overflow-x-auto">
                @if (empty($rows))
                    <div class="text-center py-8 text-gray-500">{{ __('Tidak ada log.') }}</div>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Waktu (WIB)') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Pengguna') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Aksi') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Subjek') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Detail') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('IP') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($rows as $r)
                                <tr>
                                    <td class="px-4 py-3 text-xs text-gray-700 whitespace-nowrap">{{ $r['created_at'] }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $r['user'] }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-800">{{ $r['action'] }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600">{{ $r['subject'] }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600 max-w-md break-all">{{ $r['detail'] }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-500">{{ $r['ip'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-4 flex items-center justify-between">
                        <button wire:click="setPage({{ $page - 1 }})" @disabled($page <= 1) class="px-3 py-1 border rounded text-xs disabled:opacity-40">{{ __('Sebelumnya') }}</button>
                        <span class="text-xs text-gray-500">{{ __('Halaman') }} {{ $page }} / {{ $lastPage }}</span>
                        <button wire:click="setPage({{ $page + 1 }})" @disabled($page >= $lastPage) class="px-3 py-1 border rounded text-xs disabled:opacity-40">{{ __('Berikutnya') }}</button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
