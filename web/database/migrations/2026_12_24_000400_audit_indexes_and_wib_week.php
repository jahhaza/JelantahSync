<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Audit 24 Des: satu pengangkutan hanya boleh masuk satu batch, indeks untuk kolom relasi,
 * dan minggu anomali di swk_metrics_weekly dihitung menurut WIB. Tidak mengubah data.
 */
return new class extends Migration
{
    private const RELASI = [
        'anomalies' => ['device_id', 'reviewed_by', 'vendor_id'],
        'device_commands' => ['device_id'],
        'devices' => ['swk_id'],
        'pickups' => ['collector_id', 'route_stop_id'],
        'route_stops' => ['device_id'],
        'routes' => ['created_by'],
        'sales' => ['offtaker_id'],
        'user_swk' => ['swk_id'],
        'vendors' => ['swk_id'],
    ];

    public function up(): void
    {
        Schema::table('batch_pickups', fn (Blueprint $table) => $table->unique('pickup_id'));

        foreach (self::RELASI as $nama => $kolom) {
            Schema::table($nama, fn (Blueprint $table) => array_map(fn ($k) => $table->index($k), $kolom));
        }

        // created_at disimpan sebagai jam UTC tanpa zona, jadi harus dinyatakan UTC dulu.
        $this->view("a.created_at AT TIME ZONE 'UTC' AT TIME ZONE 'Asia/Jakarta'");
    }

    public function down(): void
    {
        $this->view("a.created_at AT TIME ZONE 'Asia/Jakarta'");

        foreach (self::RELASI as $nama => $kolom) {
            Schema::table($nama, fn (Blueprint $table) => array_map(fn ($k) => $table->dropIndex([$k]), $kolom));
        }

        Schema::table('batch_pickups', fn (Blueprint $table) => $table->dropUnique(['pickup_id']));
    }

    /** Isinya sama dengan migrasi awal, kecuali waktu anomali. */
    private function view(string $waktuAnomali): void
    {
        DB::statement(<<<SQL
            CREATE OR REPLACE VIEW swk_metrics_weekly AS
            WITH dep AS (
                SELECT d.swk_id,
                       date_trunc('week', dp.device_ts AT TIME ZONE 'Asia/Jakarta')::date AS week,
                       dp.vendor_id,
                       dp.accepted,
                       dp.volume_ml
                FROM deposits dp
                JOIN devices d ON d.id = dp.device_id
            ),
            agg AS (
                SELECT swk_id,
                       week,
                       count(DISTINCT vendor_id) FILTER (WHERE vendor_id IS NOT NULL) AS active_vendors,
                       coalesce(sum(volume_ml) FILTER (WHERE accepted), 0) / 1000.0 AS volume_l,
                       CASE WHEN count(*) = 0 THEN 0
                            ELSE count(*) FILTER (WHERE NOT accepted)::numeric / count(*) END AS reject_rate
                FROM dep
                GROUP BY swk_id, week
            ),
            anom AS (
                SELECT d.swk_id,
                       date_trunc('week', {$waktuAnomali})::date AS week,
                       count(*) AS anomaly_count
                FROM anomalies a
                JOIN devices d ON d.id = a.device_id
                GROUP BY 1, 2
            )
            SELECT agg.swk_id,
                   agg.week,
                   agg.active_vendors,
                   agg.volume_l,
                   agg.reject_rate,
                   coalesce(anom.anomaly_count, 0) AS anomaly_count
            FROM agg
            LEFT JOIN anom ON anom.swk_id = agg.swk_id AND anom.week = agg.week
            SQL);
    }
};
