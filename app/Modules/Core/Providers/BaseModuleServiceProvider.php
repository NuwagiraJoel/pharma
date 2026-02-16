<?php

namespace App\Modules\Core\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

abstract class BaseModuleServiceProvider extends ServiceProvider
{
    protected string $moduleName;
    protected string $modulePath;
    protected static array $registeredApiRoutes = [];
    protected static array $registeredWebRoutes = [];

    public function register(): void
    {
        $this->registerConfig();
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
        $this->registerWebRoutes();
        $this->registerViews();
        $this->registerMigrations();
    }

    protected function registerApiRoutes(): void
    {
        $apiRoutes = $this->modulePath . '/Routes/api.php';

        if (file_exists($apiRoutes)) {
            $key = $this->modulePath . ':api';
            if (isset(self::$registeredApiRoutes[$key])) {
                return;
            }
            self::$registeredApiRoutes[$key] = true;
            Route::middleware('api')
                ->group($apiRoutes);
        }
    }

    protected function registerWebRoutes(): void
    {
        $webRoutes = $this->modulePath . '/Routes/web.php';

        if (file_exists($webRoutes)) {
            $key = $this->modulePath . ':web';
            if (isset(self::$registeredWebRoutes[$key])) {
                return;
            }
            self::$registeredWebRoutes[$key] = true;
            Route::middleware('web')
                ->group($webRoutes);
        }
    }

    protected function registerViews(): void
    {
        if (is_dir($this->modulePath . '/Resources/views')) {
            $this->loadViewsFrom(
                $this->modulePath . '/Resources/views',
                $this->moduleName
            );
        }
    }

    protected function registerMigrations(): void
    {
        // Load migrations during console commands OR during web installer
        // The installer uses Artisan::call() from web request, so we need to check INSTALLING flag
        $isInstalling = env('INSTALLING', 'false') === 'true';
        $shouldLoadMigrations = $this->app->runningInConsole() || $isInstalling;
        
        if (
            $shouldLoadMigrations &&
            is_dir($this->modulePath . '/Database/Migrations')
        ) {
            $this->loadMigrationsFrom(
                $this->modulePath . '/Database/Migrations'
            );
        }
    }

    protected function registerConfig(): void
    {
        $configPath = $this->modulePath . '/Config/' . $this->moduleName . '.php';

        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, $this->moduleName);
        }
    }
}
