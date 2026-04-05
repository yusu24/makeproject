<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Core\Services\TenantService::class, function ($app) {
            return new \App\Core\Services\TenantService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Gate::policy(\App\Modules\Category\Budidaya\Models\ProductionCycle::class, \App\Modules\Category\Budidaya\Policies\BudidayaPolicy::class);
    }
}
