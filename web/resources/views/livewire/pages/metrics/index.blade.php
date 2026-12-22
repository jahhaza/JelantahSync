<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Metrik SWK') }}</h2>
            <a href="{{ route('exports', ['dataset' => 'swk-metrics']) }}" class="px-3 py-2 bg-gray-800 text-white rounded text-xs font-semibold">CSV</a>
        </div>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Metrik Mingguan per SWK') }}</h3>
                <p class="text-xs text-gray-500">{{ __('Isi view swk_metrics_weekly; minggu dihitung dalam WIB.') }}</p>
            </div>
            <div class="px-6 py-4 overflow-x-auto">
                @if (empty($rows))
                    <div class="text-center py-8 text-gray-500">{{ __('Belum ada metrik mingguan.') }}</div>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Minggu') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('SWK') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Liter') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Pedagang aktif') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Rasio ditolak') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ __('Anomali') }}</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $row['week'] }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $row['swk_code'] }} <span class="text-xs text-gray-500">{{ $row['swk_name'] }}</span></td>
                                    <td class="px-4 py-3 text-sm text-right">{{ number_format($row['volume_l'], 1) }}</td>
                                    <td class="px-4 py-3 text-sm text-right">{{ $row['active_vendors'] }}</td>
                                    <td class="px-4 py-3 text-sm text-right">{{ $row['reject_rate'] }}%</td>
                                    <td class="px-4 py-3 text-sm text-right">{{ $row['anomaly_count'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
