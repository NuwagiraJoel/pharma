<?php

namespace Modules\MultiStore\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use App\Models\Module;

class MultiStoreServiceProvider extends ServiceProvider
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
        // Register routes
        $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');

        // Register views with module alias
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'multistore');

        // Register migrations
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        // Register permissions when module is enabled
        $this->registerPermissions();
    }

    /**
     * Register module permissions
     */
    protected function registerPermissions(): void
    {
        // CRITICAL: Don't register permissions if application is not installed
        $installPath = storage_path('app/installed');
        if (!file_exists($installPath)) {
            // Application not installed - skip permission registration
            return;
        }
        
        try {
            // Check if database is available
            if (!app()->bound('db')) {
                return;
            }
            
            // Try to check database connection
            \Illuminate\Support\Facades\DB::connection()->getPdo();
        } catch (\Exception $e) {
            // Database not available - skip permission registration
            return;
        }
        
        try {
            // Check if modules table exists
            if (!\Illuminate\Support\Facades\Schema::hasTable('modules')) {
                // Table doesn't exist yet - skip (will be registered during installation)
                return;
            }
            
            // Check if permissions table exists
            if (!\Illuminate\Support\Facades\Schema::hasTable('permissions')) {
                // Permissions table doesn't exist yet - skip (will be registered during installation)
                return;
            }

            $module = Module::where('alias', 'multistore')->first();
            
            // Only register permissions if module exists and is enabled
            // This ensures permissions disappear when module is disabled
            if ($module && $module->is_enabled) {
                $this->registerPermissionsDirectly();
            }
        } catch (\Exception $e) {
            // Database error - skip permission registration
            // Permissions will be registered during installation or when database is ready
            return;
        }
    }

    /**
     * Register permissions directly
     */
    protected function registerPermissionsDirectly(): void
    {
        // Double-check installation status before registering
        $installPath = storage_path('app/installed');
        if (!file_exists($installPath)) {
            return;
        }
        
        if (function_exists('register_module_permissions')) {
            register_module_permissions('Multi-Store', [
                'manage-stores',
                'view-stores',
                'create-stores',
                'edit-stores',
                'delete-stores',
                'transfer-stock',
            ], 'Multi-Store');
        }
    }
}

