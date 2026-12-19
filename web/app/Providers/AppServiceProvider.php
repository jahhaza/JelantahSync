<?php

namespace App\Providers;

use App\Models\Card;
use App\Models\Device;
use App\Models\Offtaker;
use App\Models\PointsRule;
use App\Models\Swk;
use App\Models\Vendor;
use App\Observers\AuditObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // FR-03: audit otomatis perubahan master data oleh pengguna login.
        foreach ([Swk::class, Device::class, Vendor::class, Card::class, PointsRule::class, Offtaker::class] as $model) {
            $model::observe(AuditObserver::class);
        }
    }
}
