<div class="py-6" data-gulir>
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div data-masuk class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Rekomendasi Kebijakan') }}</h2>
        </div>

        <div data-masuk class="card-angkat bg-white shadow sm:rounded-lg p-6 border border-yellow-200">
            <h3 class="text-lg font-medium text-gray-900 mb-2">{{ __('Tersedia setelah data pilot terkumpul') }}</h3>
            <p class="text-sm text-gray-600">
                {{ __('DSS kebijakan (prioritas SWK, lokasi kandidat, kapasitas armada) belum aktif.') }}
            </p>
            @if (! ($policy['available'] ?? false))
                <p class="text-xs text-gray-500 mt-3">
                    {{ __('Status layanan') }}: {{ $policy['message'] ?? '-' }}
                    @if (! empty($policy['ref']))
                        <span class="ml-1">({{ $policy['ref'] }})</span>
                    @endif
                </p>
            @endif
        </div>
    </div>
</div>
