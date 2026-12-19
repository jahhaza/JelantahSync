<div>
<div class="py-6">
    <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">

        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Dashboard Collector') }}
            </h2>
        </div>
        <div class="bg-white shadow sm:rounded-lg p-6 border border-yellow-200">
            <h3 class="text-lg font-medium text-gray-900 mb-2">
                {{ __('Rencana Angkut Hari Ini') }}
            </h3>
            <p class="text-sm text-gray-600 mb-4">
                {{ __('Lihat daftar stop, navigasi ke Google Maps, dan konfirmasi pengambilan manual.') }}
            </p>
            <a href="{{ route('routes.index') }}" class="inline-flex items-center px-4 py-3 bg-gray-800 text-white text-sm font-semibold rounded-md hover:bg-gray-700">
                {{ __('Buka Rencana Angkut') }}
            </a>
        </div>
    </div>
</div>
</div>
