<?php

namespace App\Modules\Manufaktur;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

class ManufakturServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->registerRoutes();
    }

    protected function registerRoutes(): void
    {
        Route::prefix('api')->group(function () {
            $this->loadRoutesFrom(__DIR__ . '/routes.php');
        });
    }
}
