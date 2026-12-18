<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard Collector') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow sm:rounded-lg p-6 border border-yellow-200">
                <h3 class="text-lg font-medium text-gray-900 mb-2">
                    {{ __('Rencana Angkut belum tersedia') }}
                </h3>
                <p class="text-sm text-gray-600">
                    {{ __('Tampilan rencana angkut dan konfirmasi pengambilan akan tersedia di Tahap B. Saat ini hanya placeholder dashboard untuk peran collector.') }}
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
