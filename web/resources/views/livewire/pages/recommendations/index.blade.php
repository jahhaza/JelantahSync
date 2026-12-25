<div data-gulir>
<x-page :title="__('Rekomendasi Kebijakan')" :subtitle="__('Prioritas SWK, lokasi kandidat, dan kapasitas armada')">
    <div data-masuk class="card">
        <x-empty icon="idea" :title="__('Tersedia setelah data pilot terkumpul')">
            <p>{{ __('Rekomendasi kebijakan butuh data dari mesin yang sudah beroperasi di lapangan. Untuk kebutuhan harian, pakai Rekomendasi Hari Ini di dashboard.') }}</p>
            @if (! ($policy['available'] ?? false) && ($policy['code'] ?? '') !== 'NOT_IMPLEMENTED')
                <p class="mt-2">{{ $policy['message'] ?? '' }}</p>
            @endif
            <x-button variant="secondary" :href="route('dashboard')" wire:navigate class="mt-4">{{ __('Buka Dashboard') }}</x-button>
        </x-empty>
    </div>
</x-page>
</div>
