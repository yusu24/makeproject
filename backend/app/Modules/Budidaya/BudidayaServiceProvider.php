<?php

namespace App\Modules\Budidaya;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

class BudidayaServiceProvider extends ServiceProvider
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
        $this->registerRoutes();
    }

    /**
     * Register the module routes.
     */
    protected function registerRoutes(): void
    {
        Route::prefix('api')->group(function () {
            $this->loadRoutesFrom(__DIR__ . '/routes.php');
        });
    }
}
