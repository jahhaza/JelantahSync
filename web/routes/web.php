<?php

use App\Livewire\Pages\Dashboard;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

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
});

Route::view('profile', 'profile')->middleware(['auth'])->name('profile');

require __DIR__.'/auth.php';
