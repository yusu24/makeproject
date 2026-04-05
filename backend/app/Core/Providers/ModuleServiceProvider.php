<?php

namespace App\Core\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadModuleRoutes();
    }

    protected function loadModuleRoutes(): void
    {
        $modulesPath = app_path('Modules');

        if (!is_dir($modulesPath)) {
            return;
        }

        $finder = new Finder();
        // Determine if we are looking for specific route files or just any php file in Routes
        // Approach: Scan for Routes/api.php and Routes/web.php in each module
        
        $modules = array_diff(scandir($modulesPath), ['.', '..']);

        foreach ($modules as $module) {
            $modulePath = $modulesPath . '/' . $module;
            
            // Check for sub-modules (Category/Budidaya)
            if (is_dir($modulePath) && $module === 'Category') {
                $categories = array_diff(scandir($modulePath), ['.', '..']);
                foreach ($categories as $category) {
                    $this->registerRoutes($modulePath . '/' . $category, strtolower($module) . '/' . strtolower($category));
                }
            } else {
                $this->registerRoutes($modulePath, strtolower($module));
            }
        }
    }

    protected function registerRoutes(string $path, string $prefix): void
    {
        // Load API Routes
        if (file_exists($path . '/Routes/api.php')) {
            Route::prefix('api/' . $prefix)
                ->middleware('api')
                ->group($path . '/Routes/api.php');
        }

        // Load Web Routes
        if (file_exists($path . '/Routes/web.php')) {
            Route::prefix($prefix)
                ->middleware('web')
                ->group($path . '/Routes/web.php');
        }
    }
}
