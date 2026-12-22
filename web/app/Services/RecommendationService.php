<?php

namespace App\Services;

use App\Models\Anomaly;
use App\Models\Prediction;
use App\Models\Telemetry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * FR-110: panel "Rekomendasi Hari Ini" dari keluaran DSS operasional.
 * DSS kebijakan (FR-111..115) masih stub 501 di analytics → placeholder.
 */
class RecommendationService
{
    public function __construct(private readonly RoutePlanService $routes) {}

    /**
     * @return array{pickup_today: list<array<string, mixed>>, high_anomalies: list<array<string, mixed>>, full_in_24h: list<array<string, mixed>>}
     */
    public function daily(): array
    {
        $pickup = $this->routes->candidates()->map(fn (array $row) => [
            'device_id' => $row['device']->id,
            'device_code' => $row['device']->code,
            'level_pct' => $row['level_pct'],
            'load_l' => $row['load_l'],
            'url' => '/devices/'.$row['device']->id,
        ])->values()->all();

        $anomalies = Anomaly::query()
            ->where('status', 'terbuka')
            ->where('severity', 'high')
            ->with('device:id,code')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Anomaly $anomaly) => [
                'id' => $anomaly->id,
                'code' => $anomaly->code,
                'device_code' => $anomaly->device?->code,
                'url' => '/anomalies',
            ])->all();

        $now = Carbon::now();
        $levels = Telemetry::query()
            ->selectRaw('DISTINCT ON (device_id) device_id, level_pct')
            ->orderBy('device_id')
            ->orderByDesc('device_ts')
            ->orderByDesc('id')
            ->get()
            ->keyBy('device_id');

        $full = Prediction::query()
            ->whereNotNull('full_at')
            ->whereBetween('full_at', [$now, $now->copy()->addDay()])
            ->with('device:id,code')
            ->orderBy('full_at')
            ->get()
            ->map(fn (Prediction $prediction) => [
                'device_id' => $prediction->device_id,
                'device_code' => $prediction->device?->code,
                'full_at' => $prediction->full_at->toIso8601ZuluString(),
                'level_pct' => (float) ($levels[$prediction->device_id]->level_pct ?? 0),
                'url' => '/devices/'.$prediction->device_id,
            ])->all();

        return [
            'pickup_today' => $pickup,
            'high_anomalies' => $anomalies,
            'full_in_24h' => $full,
        ];
    }

    /**
     * Panggil stub DSS kebijakan. 501 dari analytics → placeholder yang bisa
     * ditampilkan UI ("Tersedia setelah data pilot terkumpul"), bukan error.
     *
     * @return array<string, mixed>
     */
    public function policy(string $type = 'swk-priority'): array
    {
        try {
            $response = Http::timeout((int) config('jelantahsync.analytics.timeout'))
                ->acceptJson()
                ->post(rtrim((string) config('jelantahsync.analytics.base_url'), '/').'/dss/'.$type, []);

            if ($response->status() === 501) {
                return [
                    'available' => false,
                    'code' => $response->json('code', 'NOT_IMPLEMENTED'),
                    'ref' => $response->json('ref'),
                    'message' => 'Tersedia setelah data pilot terkumpul.',
                ];
            }

            if ($response->successful()) {
                return ['available' => true, 'data' => $response->json()];
            }

            return ['available' => false, 'code' => 'ANALYTICS_ERROR', 'message' => 'Layanan analitik tidak tersedia.'];
        } catch (Throwable) {
            return ['available' => false, 'code' => 'ANALYTICS_UNAVAILABLE', 'message' => 'Layanan analitik tidak tersedia.'];
        }
    }
}
