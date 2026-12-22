<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * W1.7 P1: penghitung duplikat untuk Log Sync (FR-27), ref penukaran poin
 * unik (FR-53), dan satu penjualan per batch (FR-72).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->unsignedBigInteger('duplicate_events')->default(0)->after('last_queue_len');
        });

        // Partial unique: ref setoran (id event) dan koreksi tidak terpengaruh.
        DB::statement('CREATE UNIQUE INDEX points_ledger_redemption_ref_unique ON points_ledger (ref) WHERE reason = \'redemption\' AND ref IS NOT NULL');

        // Satu batch hanya boleh dijual sekali.
        Schema::table('sales', function (Blueprint $table) {
            $table->unique('batch_id');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['batch_id']);
        });

        DB::statement('DROP INDEX IF EXISTS points_ledger_redemption_ref_unique');

        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn('duplicate_events');
        });
    }
};
