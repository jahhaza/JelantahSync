<?php

use App\Livewire\Pages\Dashboard;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

// ID selalu angka yang muat di bigint. Selain itu 404, bukan galat database.
Route::patterns(array_fill_keys(['swk', 'device', 'vendor', 'card', 'route', 'batch'], '[0-9]{1,18}'));

// Halaman Livewire (Tahap A). Route::livewire menangani parameter {id} ke mount().
Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');

    Route::livewire('swk', \App\Livewire\Pages\SwkIndex::class)->name('swk.index');
    Route::livewire('swk/create', \App\Livewire\Pages\SwkForm::class)->name('swk.create');
    Route::livewire('swk/{swk}/edit', \App\Livewire\Pages\SwkForm::class)->name('swk.edit');

    Route::livewire('devices', \App\Livewire\Pages\DeviceIndex::class)->name('devices.index');
    Route::livewire('devices/create', \App\Livewire\Pages\DeviceForm::class)->name('devices.create');
    Route::livewire('devices/{device}/edit', \App\Livewire\Pages\DeviceForm::class)->name('devices.edit');
    Route::livewire('devices/{device}', \App\Livewire\Pages\DeviceShow::class)->name('devices.show');

    Route::livewire('vendors', \App\Livewire\Pages\VendorIndex::class)->name('vendors.index');
    Route::livewire('vendors/create', \App\Livewire\Pages\VendorForm::class)->name('vendors.create');
    Route::livewire('vendors/{vendor}/edit', \App\Livewire\Pages\VendorForm::class)->name('vendors.edit');

    Route::livewire('cards', \App\Livewire\Pages\CardIndex::class)->name('cards.index');
    Route::livewire('cards/create', \App\Livewire\Pages\CardForm::class)->name('cards.create');
    Route::livewire('cards/{card}/edit', \App\Livewire\Pages\CardForm::class)->name('cards.edit');

    Route::livewire('anomalies', \App\Livewire\Pages\AnomalyIndex::class)->name('anomalies.index');

    Route::livewire('routes', \App\Livewire\Pages\RouteIndex::class)->name('routes.index');
    Route::livewire('routes/{route}', \App\Livewire\Pages\RouteShow::class)->name('routes.show');

    Route::livewire('batches', \App\Livewire\Pages\BatchIndex::class)->name('batches.index');
    Route::livewire('batches/{batch}', \App\Livewire\Pages\BatchShow::class)->name('batches.show');

    Route::livewire('reports/monthly', \App\Livewire\Pages\MonthlyReport::class)->name('reports.monthly');
    Route::livewire('metrics', \App\Livewire\Pages\SwkMetrics::class)->name('metrics.index');
    Route::livewire('recommendations', \App\Livewire\Pages\Recommendations::class)->name('recommendations.index');

    // W1.7 P1: audit log, log sync per mesin, tukar poin, offtaker.
    Route::livewire('audit-logs', \App\Livewire\Pages\AuditLogIndex::class)->name('audit-logs.index');
    Route::livewire('devices/{device}/sync-log', \App\Livewire\Pages\SyncLog::class)->name('devices.sync-log');
    Route::livewire('vendors/{vendor}', \App\Livewire\Pages\VendorShow::class)->name('vendors.show');
    Route::livewire('offtakers', \App\Livewire\Pages\OfftakerIndex::class)->name('offtakers.index');

    // FR-91: ekspor CSV untuk admin/operator (collector 403 tercatat middleware).
    Route::get('exports/{dataset}', \App\Http\Controllers\Web\ExportController::class)
        ->middleware('can:viewAny,App\Models\Swk')
        ->name('exports');
});

Route::view('profile', 'profile')->middleware(['auth'])->name('profile');

require __DIR__.'/auth.php';
