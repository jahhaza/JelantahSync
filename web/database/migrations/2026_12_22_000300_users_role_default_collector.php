<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Review PR #1 F0: akun tanpa peran eksplisit tidak boleh otomatis menjadi operator.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'collector'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'operator'");
    }
};
