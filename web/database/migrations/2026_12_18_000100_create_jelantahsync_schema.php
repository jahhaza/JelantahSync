<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Skema MVP JelantahSync (PRD Bagian 9 + placeholder HW 6.3 + DSS 5.12).
 *
 * Satu migrasi sengaja dibuat agar urutan FK/view mudah dibaca; rincian
 * perubahan berikutnya memakai migrasi terpisah.
 *
 * shortcut: satu migrasi besar, pecah saat skema mulai berubah di Fase 2.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS postgis');

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'operator', 'collector'])->default('operator');
        });

        Schema::create('swk', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('district')->nullable();
            $table->unsignedInteger('active_stalls')->default(0);
            $table->string('open_hours', 32)->default('16:00-23:00');
            $table->string('signal_quality', 16)->nullable();
            $table->string('data_source', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        DB::statement('ALTER TABLE swk ADD COLUMN location geography(Point,4326)');
        DB::statement('CREATE INDEX swk_location_gix ON swk USING gist (location)');

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('swk_id')->constrained('swk')->restrictOnDelete();
            $table->string('source', 16)->default('simulator');
            $table->string('protocol', 32)->default('esp-node-v1');
            $table->decimal('tank_capacity_l', 6, 2)->default(40);
            $table->decimal('tank_height_cm', 6, 2)->default(60);
            $table->text('secret_encrypted');
            $table->string('status', 16)->default('active');
            $table->unsignedInteger('config_version')->default(1);
            $table->timestampTz('last_seen_at')->nullable();
            $table->unsignedInteger('last_queue_len')->nullable();
            // Placeholder HW 6.3.
            $table->string('firmware_version', 32)->nullable();
            $table->string('hardware_rev', 32)->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->integer('rssi_last')->nullable();
            $table->jsonb('calibration')->nullable();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('swk_id')->constrained('swk')->restrictOnDelete();
            $table->string('stall_no', 16)->nullable();
            $table->string('food_type', 64)->nullable();
            $table->string('name')->nullable(); // data pribadi seminimal mungkin (PRD 10)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 32)->unique(); // huruf besar hex tanpa pemisah
            $table->string('uid_hash')->unique();
            $table->string('holder_type', 16); // vendor | collector
            $table->unsignedBigInteger('holder_id');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['holder_type', 'holder_id']);
        });

        Schema::create('user_swk', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('swk_id')->constrained('swk')->cascadeOnDelete();
            $table->primary(['user_id', 'swk_id']);
        });

        Schema::create('device_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('seq');
            $table->string('type', 16);
            $table->timestampTz('device_ts');
            $table->timestampTz('received_at');
            $table->jsonb('payload');
            $table->string('source', 16);
            $table->boolean('is_simulated')->default(true);
            $table->string('ingest_status', 16)->default('accepted'); // accepted | rejected
            $table->timestamps();
            $table->unique(['device_id', 'seq']);
            $table->index(['device_id', 'device_ts']);
        });

        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->nullable()->unique()->constrained('device_events')->nullOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->timestampTz('device_ts');
            $table->decimal('weight_g', 10, 2);
            $table->decimal('volume_ml', 10, 2);
            $table->decimal('density', 6, 4)->nullable();
            $table->boolean('water_detected')->default(false);
            $table->boolean('accepted')->default(true);
            $table->string('reject_reason', 32)->nullable();
            $table->integer('points')->default(0);
            $table->integer('device_points')->nullable();
            // Placeholder DSS-04 & HW 6.3.
            $table->string('quality_grade', 2)->nullable();
            $table->jsonb('sensor_flags')->nullable();
            $table->integer('raw_weight_adc')->nullable();
            $table->decimal('raw_level_cm_before', 6, 2)->nullable();
            $table->decimal('raw_level_cm_after', 6, 2)->nullable();
            $table->integer('water_sensor_raw')->nullable();
            $table->timestamps();
            $table->index(['device_id', 'device_ts']);
            $table->index(['vendor_id', 'device_ts']);
        });

        Schema::create('telemetry', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->nullable()->unique()->constrained('device_events')->nullOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->timestampTz('device_ts');
            $table->decimal('level_cm', 6, 2);
            $table->decimal('level_pct', 5, 2);
            $table->integer('rssi')->nullable();
            // Placeholder HW 6.3 (HW-08, HW-09).
            $table->decimal('temperature_c', 5, 2)->nullable();
            $table->string('power_source', 16)->nullable();
            $table->decimal('battery_v', 5, 2)->nullable();
            $table->boolean('door_open')->default(false);
            $table->timestamps();
            $table->index(['device_id', 'device_ts']);
        });

        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('status', 16)->default('draft'); // draft | planned | done
            $table->unsignedInteger('total_distance_m')->nullable();
            $table->unsignedInteger('baseline_distance_m')->nullable();
            $table->decimal('saving_pct', 5, 2)->nullable();
            $table->string('matrix_source', 16)->nullable(); // osrm | haversine | mixed | fallback
            $table->jsonb('warnings')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('date');
        });

        Schema::create('route_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained('routes')->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('sequence');
            $table->decimal('predicted_level_pct', 5, 2)->nullable();
            $table->decimal('load_l', 8, 2)->default(0);
            $table->string('status', 16)->default('planned'); // planned | picked_up | skipped
            $table->timestamps();
            $table->unique(['route_id', 'sequence']);
        });

        Schema::create('pickups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->nullable()->unique()->constrained('device_events')->nullOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->foreignId('collector_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('route_stop_id')->nullable()->constrained('route_stops')->nullOnDelete();
            $table->timestampTz('drained_at');
            $table->decimal('volume_l', 8, 2)->default(0);
            $table->string('confirmed_by', 16)->default('device'); // device | manual
            $table->timestamps();
            $table->index(['device_id', 'drained_at']);
        });

        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->decimal('volume_l', 10, 2)->default(0);
            $table->string('status', 16)->default('open'); // open | sold
            $table->timestamps();
        });

        Schema::create('batch_pickups', function (Blueprint $table) {
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pickup_id')->constrained()->cascadeOnDelete();
            $table->primary(['batch_id', 'pickup_id']);
        });

        Schema::create('offtakers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('price_per_l', 8, 2)->nullable();
            $table->timestamps();
        });
        DB::statement('ALTER TABLE offtakers ADD COLUMN location geography(Point,4326)');

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('offtaker_id')->constrained()->restrictOnDelete();
            $table->decimal('price_per_l', 8, 2);
            $table->timestampTz('sold_at');
            $table->string('doc_no', 64)->nullable();
            $table->timestamps();
        });

        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->timestampTz('full_at')->nullable();
            $table->decimal('rate', 8, 4)->nullable(); // liter/jam
            $table->string('method', 16); // holt | linear | insufficient
            $table->unsignedInteger('n_points')->nullable();
            $table->timestamps();
            $table->index(['device_id', 'created_at']);
        });

        Schema::create('points_rules', function (Blueprint $table) {
            $table->id();
            $table->decimal('per_kg', 8, 2);
            $table->timestampTz('valid_from');
            $table->timestampTz('valid_to')->nullable(); // null = terbuka
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['valid_from', 'valid_to']);
        });

        Schema::create('points_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->integer('delta');
            $table->string('reason', 32); // deposit | redemption | correction
            $table->string('ref', 64)->nullable();
            $table->timestamps();
            $table->index(['vendor_id', 'created_at']);
        });

        Schema::create('anomalies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32);
            $table->string('severity', 16)->default('medium'); // low | medium | high
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->jsonb('detail')->nullable();
            $table->string('status', 16)->default('terbuka'); // terbuka | ditinjau | selesai
            $table->text('notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'code', 'device_id']);
        });

        Schema::create('device_commands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32);
            $table->jsonb('args')->nullable();
            $table->string('status', 16)->default('pending'); // pending | acked | failed
            $table->timestampTz('acked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('device_auth_failures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('device_code')->nullable();
            $table->string('reason', 32); // BAD_SIGNATURE | DEVICE_ID_MISMATCH | PROTOCOL_MISMATCH | DEVICE_MISMATCH
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['device_id', 'created_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 64);
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->jsonb('detail')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('candidate_sites', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('source', 32)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        DB::statement('ALTER TABLE candidate_sites ADD COLUMN location geography(Point,4326)');

        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32);
            $table->string('scope', 64)->nullable();
            $table->jsonb('payload');
            $table->timestampTz('generated_at');
            $table->string('status', 16)->default('baru');
            $table->timestamps();
            $table->index(['type', 'generated_at']);
        });

        // View DSS-02: metrik per SWK per minggu (WIB).
        DB::statement(<<<'SQL'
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
                       date_trunc('week', a.created_at AT TIME ZONE 'Asia/Jakarta')::date AS week,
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

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS swk_metrics_weekly');

        Schema::dropIfExists('recommendations');
        Schema::dropIfExists('candidate_sites');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('device_auth_failures');
        Schema::dropIfExists('device_commands');
        Schema::dropIfExists('anomalies');
        Schema::dropIfExists('points_ledger');
        Schema::dropIfExists('points_rules');
        Schema::dropIfExists('predictions');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('offtakers');
        Schema::dropIfExists('batch_pickups');
        Schema::dropIfExists('batches');
        Schema::dropIfExists('pickups');
        Schema::dropIfExists('route_stops');
        Schema::dropIfExists('routes');
        Schema::dropIfExists('telemetry');
        Schema::dropIfExists('deposits');
        Schema::dropIfExists('device_events');
        Schema::dropIfExists('user_swk');
        Schema::dropIfExists('cards');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('swk');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
