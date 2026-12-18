<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Master Data Mesin') }}
        </h2>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('devices.create') }}" class="x-primary-button">
                {{ __('Tambah Mesin') }}
            </a>
        @endif
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Daftar Mesin') }}</h3>
                </div>
                <div class="px-6 py-4">
                    @if (empty($devices))
                        <div class="text-center py-8 text-gray-500">
                            {{ __('Belum ada data mesin.') }}
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Kode') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('SWK') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Sumber') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Protokol') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Terakhir Dilihat') }}</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Aksi') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($devices as $d)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $d['code'] }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-900">{{ $d['swk_code'] }} - {{ $d['swk_name'] }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-500">{{ $d['source'] }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-500">{{ $d['protocol'] }}</td>
                                            <td class="px-6 py-4 text-sm">
                                                <span class="px-2 inline-flex leading-none rounded-full
                                                    {{ $d['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                                    {{ $d['status'] }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-500">{{ $d['last_seen_at'] ?? '-' }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                <a href="{{ route('devices.show', $d['id']) }}" class="text-indigo-600 hover:text-indigo-900">{{ __('Detail') }}</a>
                                                @if (auth()->user()->isAdmin())
                                                    <a href="{{ route('devices.edit', $d['id']) }}" class="ml-3 text-indigo-600 hover:text-indigo-900">{{ __('Ubah') }}</a>
                                                    <form wire:submit.prevent="destroy({{ $d['id'] }})" class="inline ml-3">
                                                        <button type="submit" class="text-red-600 hover:text-red-900" onclick="return confirm('{{ __('Hapus mesin ini?') }}')">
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
