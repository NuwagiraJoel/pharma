<?php

namespace App\Providers; // <--- MUST be App\Providers

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Lang;
use Illuminate\Translation\Translator;
use Illuminate\Contracts\Translation\Loader as LoaderContract;
use App\Services\MenuService;
use App\Services\TranslationService;
use App\Services\EmailConfigService;
use App\Translation\DatabaseTranslationDecorator;
use App\Models\Language;
use App\Models\Setting;
use App\Helpers\CurrencyHelper;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use App\Models\ModuleRecord;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // ============================================
        // ENVIRONMENT AWARENESS: Detect Local vs cPanel
        // ============================================
        $forceProduction = (bool) config('app.installer_force_production', false);
        if ($this->app->environment('testing')) {
            $isLocal = true;
        } else {
            $isLocal = $forceProduction ? false : $this->detectLocalEnvironment();
        }
        
        // Configure environment based on detection
        if ($isLocal) {
            // LOCAL ENVIRONMENT: Enable debug, allow dev features
            config(['app.env' => 'local']);
            config(['app.debug' => true]);
            // License verification handled in LicenseManager
        } else {
            // CPANEL/PRODUCTION: Force production settings
            config(['app.env' => 'production']);
            config(['app.debug' => false]);
            // Enforce HTTPS redirection for production
            if (!app()->runningInConsole()) {
                $this->enforceHttps();
            }
        }
        
        // CRITICAL: Force session driver to 'file' if application is not installed
        // This must be done in register() to run BEFORE session service provider
        $installPath = storage_path('app/installed');
        if (!File::exists($installPath)) {
            // Not installed - force session driver to 'file' to prevent database errors
            config(['session.driver' => 'file']);
        } else {
            // Installed - check if database is available, otherwise use 'file'
            // CRITICAL: Wrap in try-catch to prevent fatal errors during bootstrap
            try {
                // Check if database service is bound first
                if (app()->bound('db') && config('database.default')) {
                    // Try to get connection - but don't fail if it's not ready
                    try {
                        \Illuminate\Support\Facades\DB::connection()->getPdo();
                        // Database is available - use configured driver (usually 'database')
                    } catch (\Exception $dbError) {
                        // Database connection failed - force 'file' driver
                        config(['session.driver' => 'file']);
                    }
                } else {
                    // No database configured or service not bound - use 'file'
                    config(['session.driver' => 'file']);
                }
            } catch (\Throwable $e) {
                // Any error - force 'file' driver to prevent bootstrap failure
                config(['session.driver' => 'file']);
            }
        }
        
        // Auto-discover and register service providers from Modules directory
        $this->registerModuleServiceProviders();
        // Skip translator extension during installation
        $installPath = storage_path('app/installed');
        $isInstalled = File::exists($installPath) || env('INSTALLED', 'false') === 'true';
        $isInstalling = env('INSTALLING', 'false') === 'true';
        
        if ($isInstalled && !$isInstalling) {
            // Only extend translator if installed and not installing
            // Extend the translator to check database first for any translation key
            $this->app->extend('translator', function (Translator $translator, $app) {
                $originalLoader = $translator->getLoader();
                $translationService = $app->make(TranslationService::class);
            
            // Create a custom loader that checks database first
            $customLoader = new class($originalLoader, $translationService) implements LoaderContract {
                protected $originalLoader;
                protected $translationService;

                public function __construct($originalLoader, TranslationService $translationService)
                {
                    $this->originalLoader = $originalLoader;
                    $this->translationService = $translationService;
                }

                public function load($locale, $group, $namespace = null)
                {
                    // Get file translations first
                    $fileTranslations = $this->originalLoader->load($locale, $group, $namespace);
                    
                    // Get database translations for this group
                    $dbTranslations = $this->getDatabaseTranslations($locale, $group);
                    
                    // Merge: database translations override file translations
                    return array_merge($fileTranslations, $dbTranslations);
                }

                protected function getDatabaseTranslations($locale, $group)
                {
                    $fallbackLocale = config('app.fallback_locale', 'en');
                    $language = Language::where('code', $locale)->where('is_active', true)->first();
                    
                    if (!$language) {
                        return [];
                    }

                    $cacheKey = "db_translations_{$locale}_{$group}";
                    
                    return \Illuminate\Support\Facades\Cache::remember($cacheKey, 3600, function () use ($language, $group, $locale, $fallbackLocale) {
                        // For simple keys (when group is '*' or null), get all simple keys
                        // Laravel uses '*' as the default group for simple keys
                        if ($group === '*' || $group === null || empty($group)) {
                            // Get translations for current locale
                            $translations = \App\Models\Translation::where('language_id', $language->id)
                                ->where('key', 'not like', '%.%') // No dots = simple key
                                ->pluck('value', 'key')
                                ->toArray();
                            
                            // Smart fallback: If current locale is not English, fill missing keys with English translations
                            if ($locale !== $fallbackLocale) {
                                $fallbackLanguage = Language::where('code', $fallbackLocale)->where('is_active', true)->first();
                                if ($fallbackLanguage) {
                                    $fallbackTranslations = \App\Models\Translation::where('language_id', $fallbackLanguage->id)
                                        ->where('key', 'not like', '%.%')
                                        ->whereNotIn('key', array_keys($translations)) // Only get missing keys
                                        ->pluck('value', 'key')
                                        ->toArray();
                                    
                                    // Merge: current locale translations take priority, fallback fills gaps
                                    $translations = array_merge($fallbackTranslations, $translations);
                                }
                            }
                        } else {
                            // Match grouped keys like "messages.Dashboard"
                            // Only get translations that are actually in this group (have the group prefix)
                            $translations = \App\Models\Translation::where('language_id', $language->id)
                                ->where('key', 'like', $group . '.%')
                                ->get()
                                ->mapWithKeys(function ($translation) use ($group) {
                                    // Remove the group prefix from the key
                                    $key = str_replace($group . '.', '', $translation->key);
                                    return [$key => $translation->value];
                                })
                                ->toArray();
                            
                            // Smart fallback for grouped keys
                            if ($locale !== $fallbackLocale) {
                                $fallbackLanguage = Language::where('code', $fallbackLocale)->where('is_active', true)->first();
                                if ($fallbackLanguage) {
                                    $fallbackTranslations = \App\Models\Translation::where('language_id', $fallbackLanguage->id)
                                        ->where('key', 'like', $group . '.%')
                                        ->get()
                                        ->mapWithKeys(function ($translation) use ($group) {
                                            $key = str_replace($group . '.', '', $translation->key);
                                            return [$key => $translation->value];
                                        })
                                        ->toArray();
                                    
                                    // Merge: current locale translations take priority, fallback fills gaps
                                    $translations = array_merge($fallbackTranslations, $translations);
                                }
                            }
                        }

                        return $translations;
                    });
                }

                public function addNamespace($namespace, $hint)
                {
                    return $this->originalLoader->addNamespace($namespace, $hint);
                }

                public function addJsonPath($path)
                {
                    return $this->originalLoader->addJsonPath($path);
                }

                public function namespaces()
                {
                    return $this->originalLoader->namespaces();
                }
            };

            // Create decorator with the custom loader (not the original translator)
            // This ensures the decorator uses our custom loader
            $decorator = new DatabaseTranslationDecorator($customLoader, $translator, $translationService);
            
            // Replace the translator instance in the container
            $app->instance('translator', $decorator);
            
            return $decorator;
            });
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Self-healing: Ensure storage directories exist (prevents 500 errors on new cPanel installs)
        $this->ensureStorageDirectoriesExist();
        
        // Self-healing: Ensure storage symlink exists (prevents 403 errors on images)
        $this->ensureStorageSymlinkExists();
        
        // Set locale from session (middleware will handle this, but keep as fallback)
        // CRITICAL: Wrap in try-catch to prevent bootstrap failures
        try {
            if (app()->bound('session') && session()->has('locale')) {
                app()->setLocale(session('locale'));
            }
        } catch (\Throwable $e) {
            // Session not available - ignore
        }

        // Share menus with all views
        // CRITICAL: Wrap in try-catch to prevent bootstrap failures
        View::composer('layouts.*', function ($view) {
            try {
                if (app()->bound('auth') && Auth::check()) {
                    $menuService = app(MenuService::class);
                    $view->with('menus', $menuService->getMenusForUser());
                }
                // Share timezone for real-time clock
                $timezoneService = app(\App\Services\CentralizedSettingsService::class);
                $view->with('timezone', $timezoneService::getTimezone());
            } catch (\Throwable $e) {
                // Services not available - use defaults
                $view->with('menus', collect([]));
                $view->with('timezone', 'UTC');
            }
        });

        // Share active languages with all views
        // Only if application is installed and database is available
        View::composer('*', function ($view) {
            // Check if application is installed before accessing database
            $installPath = storage_path('app/installed');
            if (!File::exists($installPath)) {
                // Not installed yet - use defaults
                $view->with('activeLanguages', collect([]));
                $view->with('currentLanguage', null);
                $view->with('currencySymbol', '$');
                $view->with('currency', 'USD');
                $view->with('companyName', config('app.name', 'Pharmacy Management System'));
                $view->with('favicon', null);
                return;
            }

            // Application is installed - try to load from database
            // CRITICAL: Wrap all database access in try-catch to prevent bootstrap failures
            try {
                // Check if database service is available first
                if (!app()->bound('db')) {
                    throw new \Exception('Database service not available');
                }
                
                // Check if database connection is available and tables exist
                if (Schema::hasTable('languages')) {
                    $view->with('activeLanguages', Language::active()->get());
                    $view->with('currentLanguage', Language::where('code', app()->getLocale())->first());
                } else {
                    // Tables don't exist yet - use defaults
                    $view->with('activeLanguages', collect([]));
                    $view->with('currentLanguage', null);
                }
            } catch (\Throwable $e) {
                // Database not available - use defaults
                $view->with('activeLanguages', collect([]));
                $view->with('currentLanguage', null);
            }

            // Share currency symbol globally
            // CRITICAL: Wrap all database access in try-catch to prevent bootstrap failures
            try {
                // Check if database service is available first
                if (!app()->bound('db')) {
                    throw new \Exception('Database service not available');
                }
                
                if (Schema::hasTable('settings')) {
                    $currency = Setting::get('currency', 'USD');
                    $view->with('currencySymbol', CurrencyHelper::getSymbol($currency));
                    $view->with('currency', $currency);

                    // Share company name globally (dynamic from settings)
                    $companyName = Setting::get('company_name', config('app.name', 'Pharmacy Management System'));
                    $view->with('companyName', $companyName);

                    // Share favicon globally (dynamic from settings)
                    $favicon = Setting::get('favicon');
                    $view->with('favicon', $favicon);
                } else {
                    // Tables don't exist - use defaults
                    $view->with('currencySymbol', '$');
                    $view->with('currency', 'USD');
                    $view->with('companyName', config('app.name', 'Pharmacy Management System'));
                    $view->with('favicon', null);
                }
            } catch (\Throwable $e) {
                // Database not available - use defaults
                $view->with('currencySymbol', '$');
                $view->with('currency', 'USD');
                $view->with('companyName', config('app.name', 'Pharmacy Management System'));
                $view->with('favicon', null);
            }
        });

        // Apply email configuration from database
        try {
            $emailConfigService = app(EmailConfigService::class);
            $emailConfigService->applyEmailConfig();
        } catch (\Exception $e) {
            // Silently fail if settings table doesn't exist yet (during migrations)
            // or if email settings are not configured
        }

        // Auto-register and enable core modules (Ecommerce, etc.)
        // This ensures core modules are always available without manual enabling
        try {
            $this->ensureCoreModulesRegistered();
        } catch (\Exception $e) {
            // Silently fail if database not ready or during installation
        }
    }

    /**
     * Auto-discover and register service providers from app/Modules and Modules directories
     * This allows core modules (app/Modules) and add-on modules (Modules) to be auto-loaded
     * 
     * Note: We register all service providers found. Each service provider's boot()
     * method should check if the module is enabled before doing anything.
     * This prevents database connection issues during service provider registration.
     * 
     * IMPORTANT: Skip module registration during installation to prevent fatal errors.
     * CRITICAL: Checks both app/Modules (core modules) and Modules (add-on modules)
     */
    protected function registerModuleServiceProviders(): void
    {
        // Skip module loading during installation
        // CRITICAL: Use file check first to avoid database queries during service provider registration
        $installPath = storage_path('app/installed');
        $isInstalled = File::exists($installPath);
        
        // Only check database if file exists (database might not be ready during service provider registration)
        if ($isInstalled) {
            try {
                // Try database check, but don't fail if database not ready
                $isInstalled = \App\Models\Setting::isInstalled();
            } catch (\Exception $e) {
                // Database not ready - use file check result
                $isInstalled = File::exists($installPath);
            } catch (\Throwable $e) {
                // Any other error - use file check result
                $isInstalled = File::exists($installPath);
            }
        }
        
        $isInstalling = env('INSTALLING', 'false') === 'true';
        
        if (!$isInstalled || $isInstalling) {
            // During installation, skip module registration to prevent fatal errors
            return;
        }

        // Register modules from app/Modules (core modules)
        $this->registerModulesFromPath(base_path('app/Modules'), 'App\\Modules');
        
        // Register modules from Modules (add-on modules at root level)
        $this->registerModulesFromPath(base_path('Modules'), 'Modules');
    }
    
    /**
     * Register modules from a specific path
     * 
     * @param string $modulesPath Full path to modules directory
     * @param string $namespacePrefix Namespace prefix (e.g., 'App\\Modules' or 'Modules')
     */
    protected function registerModulesFromPath(string $modulesPath, string $namespacePrefix): void
    {
        if (!File::exists($modulesPath)) {
            return;
        }

        try {
            $moduleDirs = File::directories($modulesPath);
        } catch (\Exception $e) {
            // Modules directory might not be readable - skip
            return;
        }

        foreach ($moduleDirs as $moduleDir) {
            $moduleName = basename($moduleDir);
            $serviceProviderPath = $moduleDir . '/Providers/' . $moduleName . 'ServiceProvider.php';
            
            // Check if service provider exists
            if (!File::exists($serviceProviderPath) || !is_file($serviceProviderPath)) {
                continue;
            }

            // Build the service provider class name
            $serviceProviderClass = "{$namespacePrefix}\\{$moduleName}\\Providers\\{$moduleName}ServiceProvider";
            
            // Register the service provider if class exists
            // Don't check database here - let each service provider's boot() method handle enabled/disabled logic
            try {
                if (class_exists($serviceProviderClass)) {
                    $this->app->register($serviceProviderClass);
                }
            } catch (\Exception $e) {
                // Skip module if registration fails (prevents fatal errors)
                \Illuminate\Support\Facades\Log::warning("Failed to register module service provider: {$serviceProviderClass}", [
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Ensure core modules are registered and enabled
     * This runs automatically on boot to ensure core modules are always available
     */
    protected function ensureCoreModulesRegistered(): void
    {
        // Skip during installation
        $isInstalling = env('INSTALLING', 'false') === 'true';
        if ($isInstalling) {
            return;
        }

        // Check if application is installed
        $installPath = storage_path('app/installed');
        if (!File::exists($installPath)) {
            return;
        }

        // Check if database is available
        try {
            if (!Schema::hasTable('modules')) {
                return;
            }
        } catch (\Exception $e) {
            return;
        }

        // Core modules that should always be enabled
        $coreModules = [
            [
                'alias' => 'ecommerce',
                'name' => 'Ecommerce',
                'path' => base_path('app/Modules/Ecommerce'),
            ],
        ];

        foreach ($coreModules as $moduleConfig) {
            try {
                $modulePath = $moduleConfig['path'];
                $moduleJsonPath = $modulePath . '/module.json';

                // Check if module directory and module.json exist
                if (!File::exists($modulePath) || !File::exists($moduleJsonPath)) {
                    continue;
                }

                // Read module.json
                $moduleData = json_decode(File::get($moduleJsonPath), true);
                if (!$moduleData) {
                    continue;
                }

                // Check if module is already registered
                $module = ModuleRecord::where('alias', $moduleConfig['alias'])->first();

                if (!$module) {
                    // Register the module
                    $module = ModuleRecord::create([
                        'name' => $moduleData['name'] ?? $moduleConfig['name'],
                        'alias' => $moduleConfig['alias'],
                        'version' => $moduleData['version'] ?? '1.0.0',
                        'description' => $moduleData['description'] ?? null,
                        'author' => $moduleData['author'] ?? 'PMS Team',
                        'is_enabled' => true, // Enable by default for core modules
                        'path' => $modulePath,
                        'metadata' => $moduleData,
                    ]);
                } else {
                    // Update module if needed (refresh metadata, ensure enabled)
                    $module->update([
                        'name' => $moduleData['name'] ?? $module->name ?? $moduleConfig['name'],
                        'version' => $moduleData['version'] ?? $module->version ?? '1.0.0',
                        'description' => $moduleData['description'] ?? $module->description,
                        'author' => $moduleData['author'] ?? $module->author ?? 'PMS Team',
                        'path' => $modulePath,
                        'metadata' => $moduleData,
                        'is_enabled' => true, // Always enable core modules
                    ]);
                }

                // Register module permissions if defined in module.json
                try {
                    if (isset($moduleData['permissions']) && is_array($moduleData['permissions'])) {
                        $permissionService = app(\App\Services\PermissionService::class);
                        $permissionService->registerModulePermissions($module->name, $moduleData['permissions']);
                        
                        // Ensure Super Admin has all permissions
                        try {
                            $superAdminRole = \Spatie\Permission\Models\Role::where('name', 'Super Admin')->first();
                            if ($superAdminRole) {
                                $superAdminRole->givePermissionTo($moduleData['permissions']);
                            }
                        } catch (\Exception $e) {
                            // Silently fail if roles/permissions not ready
                        }
                    }
                } catch (\Exception $e) {
                    // Silently fail
                }

                // Clear module and menu cache to refresh menus
                try {
                    $moduleHookService = app(\App\Services\ModuleHookService::class);
                    $moduleHookService->clearCache();
                    
                    $menuService = app(\App\Services\MenuService::class);
                    $menuService->clearCache();
                } catch (\Exception $e) {
                    // Silently fail
                }
            } catch (\Exception $e) {
                // Log but don't fail - continue with other modules
                if (config('app.debug')) {
                    \Illuminate\Support\Facades\Log::warning("Failed to register core module '{$moduleConfig['alias']}': " . $e->getMessage());
                }
            }
        }
    }

    /**
     * Detect if running on localhost/local environment
     * 
     * @return bool
     */
    protected function detectLocalEnvironment(): bool
    {
        if ((bool) config('app.installer_force_production', false)) {
            return false;
        }
        // Check REMOTE_ADDR (most reliable for web requests)
        $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? null;
        if (in_array($remoteAddr, ['127.0.0.1', '::1', 'localhost'])) {
            return true;
        }
        
        // Check HTTP_HOST or SERVER_NAME
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
        if (empty($host)) {
            // If no host info, check APP_URL from config
            $appUrl = config('app.url', '');
            $host = parse_url($appUrl, PHP_URL_HOST) ?? '';
        }
        
        // Check for local domain patterns
        if (strpos($host, '.test') !== false ||
            strpos($host, '.local') !== false ||
            strpos($host, 'localhost') !== false ||
            strpos($host, '127.0.0.1') !== false ||
            $host === 'localhost' ||
            $host === '127.0.0.1') {
            return true;
        }
        
        // Check APP_ENV from environment
        $appEnv = env('APP_ENV', config('app.env', 'production'));
        if (in_array(strtolower($appEnv), ['local', 'development', 'dev', 'testing'])) {
            return true;
        }
        
        // Check APP_URL for localhost patterns
        $appUrl = config('app.url', env('APP_URL', ''));
        if (strpos($appUrl, 'localhost') !== false ||
            strpos($appUrl, '127.0.0.1') !== false ||
            strpos($appUrl, '.test') !== false ||
            strpos($appUrl, '.local') !== false) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Enforce HTTPS redirection for production/cPanel environments
     */
    protected function enforceHttps(): void
    {
        // Only enforce if not already HTTPS and not in console
        if (app()->runningInConsole()) {
            return;
        }
        
        // Check if request is secure
        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
                    (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') ||
                    (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
        
        // If not secure and not local, redirect to HTTPS
        if (!$isSecure && !$this->detectLocalEnvironment()) {
            $request = request();
            if ($request && !$request->secure()) {
                // Set HTTPS in config for asset generation
                config(['app.url' => str_replace('http://', 'https://', config('app.url'))]);
            }
        }
    }
    
    /**
     * Ensure all required storage directories exist
     * This prevents 500 errors on fresh cPanel/VPS installations
     * 
     * @param bool $isProduction If true, use stricter permissions for cPanel
     */
    protected function ensureStorageDirectoriesExist(bool $isProduction = false): void
    {
        $directories = [
            storage_path('app'),
            storage_path('app/public'),
            storage_path('app/private'),
            storage_path('app/temp'),
            storage_path('framework'),
            storage_path('framework/cache'),
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('logs'),
            base_path('bootstrap/cache'),
        ];

        // Use 0755 for production (cPanel), 0775 for local (more permissive)
        $permissions = $isProduction ? 0755 : 0775;

        foreach ($directories as $directory) {
            if (!File::exists($directory)) {
                try {
                    File::makeDirectory($directory, $permissions, true);
                    // Double-check: ensure directory was actually created
                    if (!File::exists($directory)) {
                        // Try with native PHP mkdir as fallback
                        @mkdir($directory, $permissions, true);
                    }
                } catch (\Exception $e) {
                    // Try native PHP mkdir as fallback
                    @mkdir($directory, $permissions, true);
                    // Log only in debug mode to avoid cluttering logs
                    if (config('app.debug')) {
                        try {
                            \Illuminate\Support\Facades\Log::warning("Failed to create directory: {$directory}", [
                            'error' => $e->getMessage()
                        ]);
                        } catch (\Exception $logError) {
                            // Log service might not be available
                        }
                    }
                }
            }
            
            // CRITICAL: Ensure directory is writable even if it exists
            // For production, ensure 0755; for local, allow 0775
            if (File::exists($directory)) {
                if (!is_writable($directory)) {
                    try {
                        @chmod($directory, $permissions);
                    } catch (\Exception $e) {
                        // Permission change failed - continue
                    }
                }
                
                // For production, also ensure parent directories have correct permissions
                if ($isProduction) {
                    $parent = dirname($directory);
                    if (File::exists($parent) && !is_writable($parent)) {
                        @chmod($parent, 0755);
                    }
                }
            }
        }
    }

    /**
     * Ensure storage symlink exists
     * This prevents 403 errors when accessing uploaded files
     */
    protected function ensureStorageSymlinkExists(): void
    {
        $link = public_path('storage');
        $target = storage_path('app/public');

        // Only create symlink if:
        // 1. Target directory exists
        // 2. Link doesn't exist or is broken
        if (File::exists($target) && (!File::exists($link) || !is_link($link))) {
            try {
                // Remove broken symlink if exists
                if (File::exists($link) && !is_link($link)) {
                    File::delete($link);
                }

                // Create symlink (only on Unix-like systems)
                if (PHP_OS_FAMILY !== 'Windows') {
                    if (!File::exists($link)) {
                        symlink($target, $link);
                    }
                }
                // On Windows, symlink creation requires admin privileges
                // Users should run: php artisan storage:link manually
            } catch (\Exception $e) {
                // Silently fail - symlink creation requires proper permissions
                // Log only in debug mode
                if (config('app.debug')) {
                    \Illuminate\Support\Facades\Log::warning("Failed to create storage symlink: {$link}", [
                        'error' => $e->getMessage(),
                        'note' => 'Run: php artisan storage:link manually'
                    ]);
                }
            }
        }
    }
}
