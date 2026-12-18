<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Master Data SWK') }}
        </h2>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('swk.create') }}" class="x-primary-button">
                {{ __('Tambah SWK') }}
            </a>
        @endif
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Daftar SWK') }}</h3>
                </div>
                <div class="px-6 py-4">
                    @if (empty($swks))
                        <div class="text-center py-8 text-gray-500">
                            {{ __('Belum ada data SWK.') }}
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Kode') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Nama') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Distrik') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Stalls') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Sumber') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Mesin') }}</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Aksi') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($swks as $s)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $s['code'] }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-900">{{ $s['name'] }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-500">{{ $s['district'] ?? '-' }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-500">{{ $s['active_stalls'] }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-500">{{ $s['data_source'] ?? '-' }}</td>
                                            <td class="px-6 py-4 text-sm">
                                                <span class="px-2 inline-flex leading-none rounded-full
                                                    {{ $s['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                                    {{ $s['is_active'] ? __('Aktif') : __('Nonaktif') }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-500">{{ $s['device_count'] }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                @if (auth()->user()->isAdmin())
                                                    <a href="{{ route('swk.edit', $s['id']) }}" class="text-indigo-600 hover:text-indigo-900 mr-3">{{ __('Ubah') }}</a>
                                                @endif
                                                @if (auth()->user()->isAdmin())
                                                    <form wire:submit.prevent="destroy({{ $s['id'] }})" class="inline">
                                                        <button type="submit" class="text-red-600 hover:text-red-900" onclick="return confirm('{{ __('Hapus SWK ini?') }}')">
                                                            {{ __('Hapus') }}
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
