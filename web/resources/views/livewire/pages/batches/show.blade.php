<div class="py-6">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $batch->code }}</h2>
            <a href="{{ route('batches.index') }}" class="text-sm text-indigo-600 hover:underline">{{ __('Daftar') }}</a>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-4 px-6 py-4">
            <p class="text-sm text-gray-700">{{ __('Volume') }}: <strong>{{ number_format($batch->volume_l, 2) }} L</strong> · {{ __('Status') }}: {{ $batch->status }}</p>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Rantai Batch') }}</h3>
                <p class="text-xs text-gray-500">{{ __('Batch → pengangkutan → mesin/SWK → setoran → kode pedagang') }}</p>
            </div>
            <div class="px-6 py-4">
                @if (empty($chain))
                    <div class="text-center py-8 text-gray-500">{{ __('Batch belum berisi pengangkutan.') }}</div>
                @else
                    <div class="space-y-3">
                        @foreach ($chain as $row)
                            <div class="border border-gray-200 rounded-lg p-4">
                                <p class="text-sm font-medium text-gray-900">{{ $row['device_code'] }} <span class="text-xs text-gray-500">{{ $row['swk_code'] }}</span></p>
                                <p class="text-xs text-gray-600 mt-1">
                                    {{ __('Diangkut') }}: {{ $row['drained_at'] }} · {{ number_format($row['volume_l'], 2) }} L
                                </p>
                                <p class="text-xs text-gray-600">
                                    {{ __('Setoran') }}: {{ $row['deposits_count'] }} · {{ __('Pedagang') }}: {{ implode(', ', $row['vendor_codes']) ?: '-' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
