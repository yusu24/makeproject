<?php

namespace App\Modules\Retail;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

class RetailServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind repositories and services if needed for dependency injection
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
