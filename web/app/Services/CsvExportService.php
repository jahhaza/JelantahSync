<?php

namespace App\Services;

use App\Models\Anomaly;
use App\Models\Deposit;
use App\Models\Device;
use App\Models\Vendor;
use App\Support\Format;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * FR-91: ekspor CSV (setoran, anomali, laporan bulanan, metrik SWK) memakai
 * streamed response. Header aman + escape CSV injection untuk sel teks yang
 * diawali = + - @ / tab / CR.
 *
 * Formatnya untuk Excel berbahasa Indonesia: pemisah titik koma, UTF-8 dengan BOM, desimal koma,
 * tanpa pemisah ribuan. Satuan ditulis di judul kolom, bukan di sel.
 */
class CsvExportService
{
    /** dataset => awal nama file */
    private const DATASETS = ['deposits' => 'setoran', 'anomalies' => 'anomali', 'monthly-report' => 'laporan-bulanan', 'swk-metrics' => 'metrik-swk'];

    private const SIMULASI = 'SIMULASI';

    private const NYATA = 'NYATA';

    public function __construct(
        private readonly MonthlyReportService $reports,
        private readonly DashboardSummaryService $dashboard,
    ) {}

    public function supports(string $dataset): bool
    {
        return isset(self::DATASETS[$dataset]);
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

        $waktu = $dataset === 'monthly-report' ? $this->month($filters)->format('Y-m') : Carbon::now(config('jelantahsync.timezone.display'))->format('Y-m-d-His');
        $filename = self::DATASETS[$dataset].'-'.$waktu.($this->memuatSimulasi($dataset, $filters, $swkIds) ? '-'.self::SIMULASI : '').'.csv';

        return response()->streamDownload(
            function () use ($dataset, $filters, $swkIds): void {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // BOM, supaya Excel membaca UTF-8

                foreach ($this->rows($dataset, $filters, $swkIds) as $row) {
                    fputcsv($out, array_map($this->cell(...), $row), ';', '"', '');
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
            'deposits' => ['ID', 'Kode mesin', 'Kode SWK', 'Kode pedagang', 'Waktu setoran (WIB)', 'Berat (gram)', 'Volume (mL)', 'Massa jenis (g/mL)', 'Air terdeteksi', 'Diterima', 'Alasan ditolak', 'Poin', 'Jenis data'],
            'anomalies' => ['ID', 'Jenis anomali', 'Tingkat', 'Status', 'Kode mesin', 'Kode pedagang', 'Waktu tercatat (WIB)', 'Waktu ditinjau (WIB)', 'Keterangan', 'Jenis data'],
            'monthly-report' => ['Bulan', 'Kode SWK', 'Nama SWK', 'Terkumpul (liter)', 'Pedagang aktif', 'Setoran ditolak', 'Terjual (liter)', 'Estimasi nilai (Rp)', 'Harga acuan (Rp/liter)', 'Jenis data'],
            'swk-metrics' => ['Kode SWK', 'Nama SWK', 'Minggu mulai', 'Pedagang aktif', 'Volume (liter)', 'Setoran ditolak (%)', 'Jumlah anomali', 'Jenis data'],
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

    /** Escape CSV formula injection; angka tidak di-escape, desimalnya memakai koma. */
    public function cell(mixed $value): mixed
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            // 5 desimal = ketelitian volume_ml dalam liter, supaya jumlah di Excel sama dengan total di layar.
            return rtrim(rtrim(number_format($value, 5, ',', ''), '0'), ',');
        }

        $value = (string) $value;

        return preg_match('/^(?:\s*[=+\-@]|[\t\r])/', $value) ? "'".$value : $value;
    }

    /** @param array<string, mixed> $filters */
    private function month(array $filters): Carbon
    {
        return Carbon::parse($filters['month'] ?? null)->timezone(config('jelantahsync.timezone.display'));
    }

    private function jenis(bool $simulasi): string
    {
        return $simulasi ? self::SIMULASI : self::NYATA;
    }

    /** @param array<string, mixed> $filters */
    private function memuatSimulasi(string $dataset, array $filters, ?array $swkIds): bool
    {
        $tz = config('jelantahsync.timezone.display');
        $mesin = fn ($q) => $q->whereIn('source', Device::SIMULATED);

        return match ($dataset) {
            'deposits' => $this->depositQuery($filters, $tz, $swkIds)->where(fn ($q) => $q
                ->whereHas('event', fn ($e) => $e->where('is_simulated', true))
                ->orWhere(fn ($w) => $w->whereNull('event_id')->whereHas('device', $mesin)))->exists(),
            'anomalies' => $this->anomalyQuery($filters, $tz, $swkIds)->whereHas('device', $mesin)->exists(),
            default => collect($this->rows($dataset, $filters, $swkIds))->contains(fn ($row) => end($row) === self::SIMULASI),
        };
    }

    /** @param array<string, mixed> $filters */
    private function depositQuery(array $filters, string $tz, ?array $swkIds): Builder
    {
        $query = Deposit::query()
            ->when($swkIds !== null, fn ($q) => $q->whereIn('device_id', Device::query()->whereIn('swk_id', $swkIds)->select('id')))
            ->with(['device.swk:id,code', 'vendor:id,code', 'event:id,is_simulated'])
            ->when(! empty($filters['device_id']), fn ($q) => $q->where('device_id', (int) $filters['device_id']))
            ->when(! empty($filters['vendor_id']), fn ($q) => $q->where('vendor_id', (int) $filters['vendor_id']))
            ->when(! empty($filters['from']), fn ($q) => $q->where('device_ts', '>=', Carbon::parse($filters['from'], $tz)->startOfDay()->utc()))
            ->when(! empty($filters['to']), fn ($q) => $q->where('device_ts', '<=', Carbon::parse($filters['to'], $tz)->endOfDay()->utc()));

        if (isset($filters['accepted']) && $filters['accepted'] !== '') {
            $query->where('accepted', filter_var($filters['accepted'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query;
    }

    /** @param array<string, mixed> $filters */
    private function depositRows(array $filters, string $tz, ?array $swkIds): Generator
    {
        foreach ($this->depositQuery($filters, $tz, $swkIds)->orderBy('id')->lazy() as $deposit) {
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
                $deposit->reject_reason ? __('label.reject')[$deposit->reject_reason] ?? $deposit->reject_reason : null,
                (int) $deposit->points,
                $this->jenis($deposit->event?->is_simulated ?? in_array($deposit->device?->source, Device::SIMULATED, true)),
            ];
        }
    }

    /** @param array<string, mixed> $filters */
    private function anomalyQuery(array $filters, string $tz, ?array $swkIds): Builder
    {
        return Anomaly::query()
            ->when($swkIds !== null, fn ($q) => $q->where(fn ($w) => $w
                ->whereIn('device_id', Device::query()->whereIn('swk_id', $swkIds)->select('id'))
                ->orWhereIn('vendor_id', Vendor::query()->whereIn('swk_id', $swkIds)->select('id'))))
            ->with(['device:id,code,source', 'vendor:id,code'])
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', (string) $filters['status']))
            ->when(! empty($filters['code']), fn ($q) => $q->where('code', (string) $filters['code']))
            ->when(! empty($filters['severity']), fn ($q) => $q->where('severity', (string) $filters['severity']))
            ->when(! empty($filters['from']), fn ($q) => $q->where('created_at', '>=', Carbon::parse($filters['from'], $tz)->startOfDay()->utc()))
            ->when(! empty($filters['to']), fn ($q) => $q->where('created_at', '<=', Carbon::parse($filters['to'], $tz)->endOfDay()->utc()));
    }

    /** @param array<string, mixed> $filters */
    private function anomalyRows(array $filters, string $tz, ?array $swkIds): Generator
    {
        foreach ($this->anomalyQuery($filters, $tz, $swkIds)->orderBy('id')->lazy() as $anomaly) {
            yield [
                $anomaly->id,
                __('label.anomaly')[$anomaly->code] ?? $anomaly->code,
                __('label.severity')[$anomaly->severity] ?? $anomaly->severity,
                ucfirst($anomaly->status),
                $anomaly->device?->code,
                $anomaly->vendor?->code,
                $anomaly->created_at?->copy()->timezone($tz)->format('Y-m-d H:i:s'),
                $anomaly->reviewed_at?->copy()->timezone($tz)->format('Y-m-d H:i:s'),
                collect(Format::rincian($anomaly->detail))->map(fn ($v, $k) => "$k: $v")->implode(' | '),
                $this->jenis(in_array($anomaly->device?->source, Device::SIMULATED, true)),
            ];
        }
    }

    /** @param array<string, mixed> $filters */
    private function monthlyRows(array $filters, ?array $swkIds): Generator
    {
        $month = $this->month($filters);
        $report = $this->reports->build($month, $swkIds);

        foreach ($report['swk'] as $row) {
            yield [
                $month->translatedFormat('F Y'),
                $row['swk_code'],
                $row['swk_name'],
                $row['volume_l_exact'],
                $row['active_vendors'],
                $row['rejected_deposits'],
                $row['sold_l'],
                (int) round($row['estimated_value']),
                (int) round($report['price_per_l']),
                $this->jenis($row['is_simulated']),
            ];
        }
    }

    private function metricRows(?array $swkIds): Generator
    {
        $simulasi = Device::query()->whereIn('source', Device::SIMULATED)->pluck('swk_id')->flip();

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
                round($row->reject_rate * 100, 2),
                (int) $row->anomaly_count,
                $this->jenis(isset($simulasi[$row->swk_id])),
            ];
        }
    }
}
