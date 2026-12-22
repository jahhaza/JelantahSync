<div class="py-6">
    <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Rencana Angkut') }} {{ $route->date?->toDateString() }}
            </h2>
            <a href="{{ route('routes.index') }}" class="text-sm text-indigo-600 hover:underline">{{ __('Daftar') }}</a>
        </div>

        @if ($message)
            <div class="mb-4 p-3 bg-green-50 border border-green-200 rounded text-sm text-green-800">{{ $message }}</div>
        @endif

        <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-4">
            <div class="px-4 py-3 text-xs text-gray-500 border-b border-gray-200">
                {{ __('Total') }} {{ $route->total_distance_m ? number_format($route->total_distance_m / 1000, 1) . ' km' : '-' }}
                · {{ __('Baseline') }} {{ $route->baseline_distance_m ? number_format($route->baseline_distance_m / 1000, 1) . ' km' : '-' }}
                · {{ __('Hemat') }} {{ $route->saving_pct }}%
                · {{ __('Sumber matriks') }}: {{ $route->matrix_source }}
            </div>
            @foreach ($route->warnings ?? [] as $w)
                <div class="px-4 py-2 bg-yellow-50 text-xs text-yellow-800">{{ $w }}</div>
            @endforeach
            <div class="divide-y divide-gray-200">
                @forelse ($stops as $s)
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $s['sequence'] }}. {{ $s['device_code'] }} <span class="text-xs font-normal text-gray-500">{{ $s['swk_code'] }} · {{ $s['swk_name'] }}</span></p>
                                <p class="text-xs text-gray-600 mt-1">
                                    {{ __('Prediksi level') }}: {{ $s['predicted_level_pct'] }}% · {{ __('Muat') }}: {{ $s['load_l'] }} L
                                </p>
                                <p class="text-xs mt-1">
                                    <span class="px-2 py-0.5 rounded-full {{ $s['status'] === 'picked_up' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">{{ $s['status'] }}</span>
                                </p>
                            </div>
                        </div>
                        <div class="mt-3 space-y-2">
                            @if ($s['lat'] !== null && $s['lng'] !== null)
                                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $s['lat'] }},{{ $s['lng'] }}" target="_blank" rel="noopener"
                                   class="block w-full text-center px-4 py-3 bg-blue-600 text-white rounded-md font-semibold text-sm">
                                    {{ __('Navigasi ke Google Maps') }}
                                </a>
                            @endif
                            @if (in_array($s['status'], ['planned'], true) && in_array(auth()->user()->role, ['admin', 'collector'], true))
                                <button wire:click="confirmManual({{ $s['id'] }})" wire:confirm="{{ __('Catat pengambilan manual untuk stop ini?') }}"
                                        class="block w-full text-center px-4 py-3 bg-gray-800 text-white rounded-md font-semibold text-sm">
                                    {{ __('Konfirmasi Pengambilan Manual') }}
                                </button>
                            @endif
                            <a href="{{ route('devices.show', $s['device_id']) }}" wire:navigate class="block w-full text-center px-4 py-2 border border-gray-300 rounded-md text-xs text-gray-700">
                                {{ __('Detail Mesin') }}
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-sm text-gray-500">{{ __('Tidak ada stop pada rencana ini.') }}</div>
                @endforelse
            </div>
        </div>
        <p class="text-xs text-gray-500">{{ __('Konfirmasi manual hanya cadangan; dicatat confirmed_by = manual dan memunculkan anomali rendah untuk ditinjau.') }}</p>
    </div>
</div>
