<?php

use App\Models\AuditLog;
use App\Models\Swk;
use App\Models\User;
use Illuminate\Support\Facades\Route;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();

    Route::middleware(['web', 'auth', 'can:viewAny,'.Swk::class])
        ->get('/_test/admin/swk', fn () => 'admin');

    Route::middleware(['web', 'auth', 'can:view,swk'])
        ->get('/_test/swk/{swk}', fn (Swk $swk) => $swk->code);

    Route::middleware(['web', 'auth'])->get('/_test/abort', function () {
        abort(403);
    });
});

it('menolak collector di URL admin dan mencatat percobaan 403 ke audit_logs', function () {
    $collector = User::query()->where('role', 'collector')->firstOrFail();

    $this->actingAs($collector)->get('/_test/admin/swk')->assertForbidden();
    $this->actingAs($collector)->get('/_test/abort')->assertForbidden();

    $logs = AuditLog::query()->where('action', 'access.denied')->orderBy('id')->get();

    expect($logs)->toHaveCount(2)
        ->and($logs[0]->user_id)->toBe($collector->id)
        ->and($logs[0]->detail['path'])->toBe('_test/admin/swk')
        ->and($logs[0]->detail['role'])->toBe('collector')
        ->and($logs[1]->detail['path'])->toBe('_test/abort');
});

it('membatasi operator ke SWK yang ditugaskan dan menolak SWK lain', function () {
    $operator = User::query()->where('role', 'operator')->firstOrFail();
    $own = $operator->swks()->orderBy('id')->firstOrFail();
    $other = Swk::query()->whereNotIn('id', $operator->swks()->select('swk_id'))->orderBy('id')->firstOrFail();

    $this->actingAs($operator)->get('/_test/admin/swk')->assertOk();
    $this->actingAs($operator)->get('/_test/swk/'.$own->id)->assertOk()->assertSee($own->code);
    $this->actingAs($operator)->get('/_test/swk/'.$other->id)->assertForbidden();

    expect(AuditLog::query()
        ->where('action', 'access.denied')
        ->where('user_id', $operator->id)
        ->get()->first()->detail['path'])->toBe('_test/swk/'.$other->id);
});

it('mengizinkan admin pada semua SWK dan menolak peran vendor', function () {
    $admin = User::query()->where('role', 'admin')->firstOrFail();
    $other = Swk::query()->orderByDesc('id')->firstOrFail();

    $this->actingAs($admin)->get('/_test/admin/swk')->assertOk();
    $this->actingAs($admin)->get('/_test/swk/'.$other->id)->assertOk();

    $vendor = new User(['role' => 'vendor']);

    expect($vendor->can('viewAny', Swk::class))->toBeFalse();
});
