<div class="py-6">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $vendor->code }} <span class="text-sm font-normal text-gray-500">{{ $vendor->swk?->code }}</span></h2>
            <a href="{{ route('vendors.index') }}" wire:navigate class="text-sm text-indigo-600 hover:underline">{{ __('Daftar') }}</a>
        </div>

        <div class="bg-white shadow sm:rounded-lg p-6 mb-4">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div>
                    <p class="text-xs text-gray-500 uppercase">{{ __('Nama') }}</p>
                    <p class="text-sm font-medium">{{ $vendor->name }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase">{{ __('Lapak') }}</p>
                    <p class="text-sm font-medium">{{ $vendor->stall_no ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase">{{ __('Jenis Makanan') }}</p>
                    <p class="text-sm font-medium">{{ $vendor->food_type ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase">{{ __('Saldo Poin') }}</p>
                    <p class="text-xl font-semibold {{ $balance > 0 ? 'text-green-700' : 'text-gray-700' }}">{{ number_format($balance, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        @if ($canRedeem)
            <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-4">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Tukar Poin') }}</h3>
                    <p class="text-xs text-gray-500">{{ __('Penukaran manual oleh operator/admin; saldo tidak boleh negatif.') }}</p>
                </div>
                <form wire:submit.prevent="redeem" class="px-6 py-4 grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                    <div>
                        <x-input-label for="points" :value="__('Jumlah poin')" />
                        <x-text-input wire:model="points" id="points" type="number" min="1" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('points')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="ref" :value="__('Ref penukaran')" />
                        <x-text-input wire:model="ref" id="ref" class="mt-1 block w-full" placeholder="{{ __('mis. RDM-001') }}" />
                        <x-input-error :messages="$errors->get('ref')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="note" :value="__('Catatan')" />
                        <x-text-input wire:model="note" id="note" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('note')" class="mt-1" />
                    </div>
                    <div>
                        <x-primary-button class="w-full justify-center">{{ __('Tukar') }}</x-primary-button>
                    </div>
                </form>
            </div>
        @endif

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Riwayat Poin') }}</h3>
            </div>
            <div class="px-6 py-4 overflow-x-auto">
                @if (empty($ledger))
                    <div class="text-center py-6 text-gray-500">{{ __('Belum ada riwayat poin.') }}</div>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Waktu (WIB)') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Delta') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Alasan') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Ref') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($ledger as $row)
                                <tr>
                                    <td class="px-4 py-3 text-xs text-gray-700">{{ $row['created_at'] }}</td>
                                    <td class="px-4 py-3 text-sm text-right font-medium {{ $row['delta'] < 0 ? 'text-red-700' : 'text-green-700' }}">{{ $row['delta'] > 0 ? '+' : '' }}{{ $row['delta'] }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $row['reason'] }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600">{{ $row['ref'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
