<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\DB;

// Akun hanya dibuat admin DISKOP; pendaftaran publik harus tertutup (review PR #1, F0).
test('pendaftaran publik tidak tersedia', function () {
    $this->get('/register')->assertNotFound();
});

test('default kolom role adalah collector, bukan operator', function () {
    $default = DB::selectOne(
        "select column_default from information_schema.columns where table_name = 'users' and column_name = 'role'"
    )->column_default;

    expect($default)->toContain('collector');
});
