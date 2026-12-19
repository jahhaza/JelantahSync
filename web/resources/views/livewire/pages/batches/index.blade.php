<div class="py-6">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Batch Pengangkutan') }}</h2>
            @if (auth()->user()->isAdmin())
                <button wire:click="create" wire:confirm="{{ __('Buat batch dari semua pengangkutan yang belum dibatch?') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                    {{ __('Buat Batch') }}
                </button>
            @endif
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Daftar Batch') }}</h3>
            </div>
            <div class="px-6 py-4">
                @if (empty($batches))
                    <div class="text-center py-8 text-gray-500">{{ __('Belum ada batch.') }}</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Kode') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Volume') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Pengangkutan') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Aksi') }}</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($batches as $b)
                                    <tr>
                                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $b['code'] }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-700">{{ number_format($b['volume_l'], 2) }} L</td>
                                        <td class="px-4 py-3 text-sm text-gray-700">{{ $b['pickups_count'] }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-700">{{ $b['status'] }}</td>
                                        <td class="px-4 py-3 text-right text-sm">
                                            <a href="{{ route('batches.show', $b['id']) }}" wire:navigate class="text-indigo-600 hover:underline">{{ __('Rantai') }}</a>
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
