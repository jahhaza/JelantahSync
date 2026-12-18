<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Master Data Kartu') }}
        </h2>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('cards.create') }}" class="x-primary-button">
                {{ __('Tambah Kartu') }}
            </a>
        @endif
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Daftar Kartu') }}</h3>
                    <p class="text-sm text-gray-500">
                        {{ __('Input UID dilakukan manual (baca kartu via reader belum tersedia, lihat HW-05).') }}
                    </p>
                </div>
                <div class="px-6 py-4">
                    @if (empty($cards))
                        <div class="text-center py-8 text-gray-500">
                            {{ __('Belum ada data kartu.') }}
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('UID') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Pemegang') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('SWK') }}</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Aksi') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($cards as $c)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $c['uid'] }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-900">{{ $c['holder'] }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-500">{{ $c['holder_name'] ?? '-' }}</td>
                                            <td class="px-6 py-4 text-sm">
                                                <span class="px-2 inline-flex leading-none rounded-full
                                                    {{ $c['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                                    {{ $c['is_active'] ? __('Aktif') : __('Nonaktif') }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                @if (auth()->user()->isAdmin())
                                                    <a href="{{ route('cards.edit', $c['id']) }}" class="text-indigo-600 hover:text-indigo-900 mr-3">{{ __('Ubah') }}</a>
                                                    <form wire:submit.prevent="destroy({{ $c['id'] }})" class="inline ml-3">
                                                        <button type="submit" class="text-red-600 hover:text-red-900" onclick="return confirm('{{ __('Hapus kartu ini?') }}')">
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
