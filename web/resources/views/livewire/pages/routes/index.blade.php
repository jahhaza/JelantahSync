<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Rencana Angkut') }}</h2>
            @if (auth()->user()->isAdmin())
                <button wire:click="create" wire:loading.attr="disabled" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                    {{ __('Buat Rencana') }}
                </button>
            @endif
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Daftar Rencana') }}</h3>
            </div>
            <div class="px-6 py-4">
                @if (empty($routes))
                    <div class="text-center py-8 text-gray-500">{{ __('Belum ada rencana angkut.') }}</div>
                @else
                    <div class="space-y-3">
                        @foreach ($routes as $r)
                            <div class="border border-gray-200 rounded-lg p-4 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $r['date'] }} <span class="text-xs text-gray-500">· {{ $r['status'] }}</span></p>
                                    <p class="text-xs text-gray-500">
                                        {{ $r['stops_count'] }} {{ __('stop') }} · {{ $r['total_distance_m'] ? number_format($r['total_distance_m'] / 1000, 1) . ' km' : '-' }}
                                        · {{ __('hemat') }} {{ $r['saving_pct'] }}% · {{ $r['matrix_source'] }}
                                    </p>
                                </div>
                                <a href="{{ route('routes.show', $r['id']) }}" wire:navigate class="text-sm text-indigo-600 hover:underline font-medium">{{ __('Lihat detail') }}</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
