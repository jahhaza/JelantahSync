<?php

namespace App\Services;

use App\Models\Anomaly;
use App\Models\Deposit;
use App\Models\Device;
use App\Models\Vendor;
use Generator;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * FR-91: ekspor CSV (setoran, anomali, laporan bulanan, metrik SWK) memakai
 * streamed response. Header aman + escape CSV injection untuk sel teks yang
 * diawali = + - @ / tab / CR.
 */
class CsvExportService
{
    private const DATASETS = ['deposits', 'anomalies', 'monthly-report', 'swk-metrics'];

    public function __construct(
        private readonly MonthlyReportService $reports,
        private readonly DashboardSummaryService $dashboard,
    ) {}

    public function supports(string $dataset): bool
    {
        return in_array($dataset, self::DATASETS, true);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $swkIds  SWK yang boleh diekspor; null = semua (admin)
     */
    public function download(string $dataset, array $filters = [], ?array $swkIds = null): StreamedResponse
    {
        if (! $this->supports($dataset)) {
            throw new \InvalidArgumentException("Dataset ekspor tidak dikenal: {$dataset}");
        }

        $filename = $dataset.'-'.Carbon::now()->timezone(config('jelantahsync.timezone.display'))->format('Ymd-His').'.csv';

        return response()->streamDownload(
            function () use ($dataset, $filters, $swkIds): void {
                $out = fopen('php://output', 'w');

                foreach ($this->rows($dataset, $filters, $swkIds) as $row) {
                    fputcsv($out, array_map($this->cell(...), $row), ',', '"', '');
                }

                fclose($out);
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Generator<int, list<mixed>>
     */
    public function rows(string $dataset, array $filters = [], ?array $swkIds = null): Generator
    {
        yield match ($dataset) {
            'deposits' => ['id', 'device_code', 'swk_code', 'vendor_code', 'device_ts_wib', 'weight_g', 'volume_ml', 'density', 'water_detected', 'accepted', 'reject_reason', 'points'],
            'anomalies' => ['id', 'code', 'severity', 'status', 'device_code', 'vendor_code', 'created_at_wib', 'reviewed_at_wib', 'detail_json'],
            'monthly-report' => ['month', 'swk_code', 'swk_name', 'volume_l', 'active_vendors', 'rejected_deposits', 'sold_l', 'estimated_value'],
            'swk-metrics' => ['swk_code', 'swk_name', 'week', 'active_vendors', 'volume_l', 'reject_rate', 'anomaly_count'],
            default => throw new \InvalidArgumentException("Dataset ekspor tidak dikenal: {$dataset}"),
        };

        $tz = config('jelantahsync.timezone.display');

        match ($dataset) {
            'deposits' => yield from $this->depositRows($filters, $tz, $swkIds),
            'anomalies' => yield from $this->anomalyRows($filters, $tz, $swkIds),
            'monthly-report' => yield from $this->monthlyRows($filters, $swkIds),
            'swk-metrics' => yield from $this->metricRows($swkIds),
        };
    }

    /** Escape CSV formula injection; angka (int/float) dibiarkan apa adanya. */
    public function cell(mixed $value): mixed
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        $value = (string) $value;

        return preg_match('/^(?:\s*[=+\-@]|[\t\r])/', $value) ? "'".$value : $value;
    }

    /** @param array<string, mixed> $filters */
    private function depositRows(array $filters, string $tz, ?array $swkIds): Generator
    {
        $query = Deposit::query()
            ->when($swkIds !== null, fn ($q) => $q->whereIn('device_id', Device::query()->whereIn('swk_id', $swkIds)->select('id')))
            ->with(['device.swk:id,code', 'vendor:id,code'])
            ->when(! empty($filters['device_id']), fn ($q) => $q->where('device_id', (int) $filters['device_id']))
            ->when(! empty($filters['vendor_id']), fn ($q) => $q->where('vendor_id', (int) $filters['vendor_id']))
            ->when(! empty($filters['from']), fn ($q) => $q->where('device_ts', '>=', Carbon::parse($filters['from'], $tz)->startOfDay()->utc()))
            ->when(! empty($filters['to']), fn ($q) => $q->where('device_ts', '<=', Carbon::parse($filters['to'], $tz)->endOfDay()->utc()));

        if (isset($filters['accepted']) && $filters['accepted'] !== '') {
            $query->where('accepted', filter_var($filters['accepted'], FILTER_VALIDATE_BOOLEAN));
        }

        foreach ($query->orderBy('id')->cursor() as $deposit) {
            yield [
                $deposit->id,
                $deposit->device?->code,
                $deposit->device?->swk?->code,
                $deposit->vendor?->code,
                $deposit->device_ts?->copy()->timezone($tz)->format('Y-m-d H:i:s'),
                (float) $deposit->weight_g,
                (float) $deposit->volume_ml,
                $deposit->density !== null ? (float) $deposit->density : null,
                (bool) $deposit->water_detected,
                (bool) $deposit->accepted,
                $deposit->reject_reason,
                (int) $deposit->points,
            ];
        }
    }

    /** @param array<string, mixed> $filters */
    private function anomalyRows(array $filters, string $tz, ?array $swkIds): Generator
    {
        $query = Anomaly::query()
            ->when($swkIds !== null, fn ($q) => $q->where(fn ($w) => $w
                ->whereIn('device_id', Device::query()->whereIn('swk_id', $swkIds)->select('id'))
                ->orWhereIn('vendor_id', Vendor::query()->whereIn('swk_id', $swkIds)->select('id'))))
            ->with(['device:id,code', 'vendor:id,code'])
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', (string) $filters['status']))
            ->when(! empty($filters['code']), fn ($q) => $q->where('code', (string) $filters['code']))
            ->when(! empty($filters['severity']), fn ($q) => $q->where('severity', (string) $filters['severity']))
            ->when(! empty($filters['from']), fn ($q) => $q->where('created_at', '>=', Carbon::parse($filters['from'], $tz)->startOfDay()->utc()))
            ->when(! empty($filters['to']), fn ($q) => $q->where('created_at', '<=', Carbon::parse($filters['to'], $tz)->endOfDay()->utc()));

        foreach ($query->orderBy('id')->cursor() as $anomaly) {
            yield [
                $anomaly->id,
                $anomaly->code,
                $anomaly->severity,
                $anomaly->status,
                $anomaly->device?->code,
                $anomaly->vendor?->code,
                $anomaly->created_at?->copy()->timezone($tz)->format('Y-m-d H:i:s'),
                $anomaly->reviewed_at?->copy()->timezone($tz)->format('Y-m-d H:i:s'),
                $anomaly->detail ?? [],
            ];
        }
    }

    /** @param array<string, mixed> $filters */
    private function monthlyRows(array $filters, ?array $swkIds): Generator
    {
        $month = ! empty($filters['month']) ? Carbon::parse((string) $filters['month']) : Carbon::now();
        $report = $this->reports->build($month, $swkIds);

        foreach ($report['swk'] as $row) {
            yield [
                $report['month'],
                $row['swk_code'],
                $row['swk_name'],
                $row['volume_l'],
                $row['active_vendors'],
                $row['rejected_deposits'],
                $row['sold_l'],
                $row['estimated_value'],
            ];
        }
    }

    private function metricRows(?array $swkIds): Generator
    {
        foreach ($this->dashboard->swkMetricsWeekly() as $row) {
            if ($swkIds !== null && ! in_array((int) $row->swk_id, $swkIds, true)) {
                continue;
            }

            yield [
                $row->swk_code,
                $row->swk_name,
                (string) $row->week,
                (int) $row->active_vendors,
                (float) $row->volume_l,
                (float) $row->reject_rate,
                (int) $row->anomaly_count,
            ];
        }
    }
}
