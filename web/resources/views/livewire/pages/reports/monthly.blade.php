<div class="py-6" data-gulir>
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div data-masuk class="flex flex-wrap items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Laporan Bulanan') }}</h2>
            <div class="flex items-end gap-3">
                <div>
                    <x-input-label for="month" :value="__('Bulan')" />
                    <input type="month" wire:model.live="month" id="month" class="mt-1 border-gray-300 rounded-md text-sm" />
                </div>
                <a href="{{ route('exports', ['dataset' => 'monthly-report', 'month' => $month]) }}"
                   class="px-3 py-2 bg-gray-800 text-white rounded text-xs font-semibold">CSV</a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
            <div data-masuk class="card-angkat bg-white shadow sm:rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">{{ __('Liter terkumpul') }}</p>
                <p class="text-xl font-semibold">{{ number_format($report['totals']['volume_l'] ?? 0, 1) }} L</p>
            </div>
            <div data-masuk class="card-angkat bg-white shadow sm:rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">{{ __('Liter terjual') }}</p>
                <p class="text-xl font-semibold">{{ number_format($report['totals']['sold_l'] ?? 0, 1) }} L</p>
                @if (($report['totals']['sold_l'] ?? 0) == 0)
                    <p class="text-xs text-gray-400">{{ __('Belum ada penjualan') }}</p>
                @endif
            </div>
            <div data-masuk class="card-angkat bg-white shadow sm:rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">{{ __('Setoran ditolak') }}</p>
                <p class="text-xl font-semibold">{{ $report['totals']['rejected_deposits'] ?? 0 }}</p>
            </div>
            <div data-masuk class="card-angkat bg-white shadow sm:rounded-lg p-4">
                <p class="text-xs text-gray-500 uppercase">{{ __('Estimasi nilai') }}</p>
                <p class="text-xl font-semibold">Rp {{ number_format($report['totals']['estimated_value'] ?? 0, 0, ',', '.') }}</p>
            </div>
        </div>

        <div data-masuk class="bg-white shadow sm:rounded-lg overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Per SWK') }}</h3>
            </div>
            <div class="px-6 py-4 overflow-x-auto">
                @if (empty($report['swk']))
                    <div class="text-center py-6 text-gray-500">{{ __('Belum ada data bulan ini.') }}</div>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('SWK') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Liter') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Pedagang aktif') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Ditolak') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Terjual') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Estimasi nilai') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($report['swk'] as $row)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $row['swk_code'] }} <span class="text-xs text-gray-500">{{ $row['swk_name'] }}</span></td>
                                    <td class="px-4 py-3 text-sm text-right">{{ number_format($row['volume_l'], 1) }}</td>
                                    <td class="px-4 py-3 text-sm text-right">{{ $row['active_vendors'] }}</td>
                                    <td class="px-4 py-3 text-sm text-right">{{ $row['rejected_deposits'] }}</td>
                                    <td class="px-4 py-3 text-sm text-right">{{ number_format($row['sold_l'], 1) }}</td>
                                    <td class="px-4 py-3 text-sm text-right">Rp {{ number_format($row['estimated_value'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <div data-muncul class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Per Pedagang') }}</h3>
            </div>
            <div class="px-6 py-4 overflow-x-auto">
                @if (empty($report['vendors']))
                    <div class="text-center py-6 text-gray-500">{{ __('Belum ada data bulan ini.') }}</div>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Pedagang') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('SWK') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Liter') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Poin') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Ditolak') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($report['vendors'] as $row)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $row['vendor_code'] }} <span class="text-xs text-gray-500">{{ $row['vendor_name'] }}</span></td>
                                    <td class="px-4 py-3 text-sm">{{ $row['swk_code'] }}</td>
                                    <td class="px-4 py-3 text-sm text-right">{{ number_format($row['volume_l'], 1) }}</td>
                                    <td class="px-4 py-3 text-sm text-right">{{ $row['points'] }}</td>
                                    <td class="px-4 py-3 text-sm text-right">{{ $row['rejected_deposits'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
