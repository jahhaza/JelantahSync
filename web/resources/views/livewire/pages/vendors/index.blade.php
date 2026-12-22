<div>
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Master Data Pedagang') }}
            </h2>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('vendors.create') }}" class="x-primary-button">
                    {{ __('Tambah Pedagang') }}
                </a>
            @endif
        </div>
        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Daftar Pedagang') }}</h3>
            </div>
            <div class="px-6 py-4">
                @if (empty($vendors))
                    <div class="text-center py-8 text-gray-500">
                        {{ __('Belum ada data pedagang.') }}
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Kode') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('SWK') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('No. Tandai') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Jenis Makanan') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Aksi') }}</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($vendors as $v)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><a href="{{ route('vendors.show', $v['id']) }}" wire:navigate class="text-indigo-600 hover:underline">{{ $v['code'] }}</a></td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ $v['swk_code'] }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-500">{{ $v['stall_no'] ?? '-' }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-500">{{ $v['food_type'] ?? '-' }}</td>
                                        <td class="px-6 py-4 text-sm">
                                            <span class="px-2 inline-flex leading-none rounded-full
                                                {{ $v['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                                {{ $v['is_active'] ? __('Aktif') : __('Nonaktif') }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            @if (auth()->user()->isAdmin())
                                                <a href="{{ route('vendors.edit', $v['id']) }}" class="text-indigo-600 hover:text-indigo-900 mr-3">{{ __('Ubah') }}</a>
                                                <form wire:submit.prevent="destroy({{ $v['id'] }})" class="inline ml-3">
                                                    <button type="submit" class="text-red-600 hover:text-red-900" onclick="return confirm('{{ __('Hapus pedagang ini?') }}')">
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
</div>
