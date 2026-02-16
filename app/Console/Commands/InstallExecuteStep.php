<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Models\User;
use App\Models\Menu;
use App\Models\Setting;
use App\Services\EnvironmentDetector;
use Spatie\Permission\Models\Role;
use App\Helpers\ModuleHelper;

class InstallExecuteStep extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'install:execute-step {step} {--payload=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Execute installation step (preflight, update_env, test_db, run_migrations, seed_database, validate_menus, etc.)';

    protected $installPath;
    protected $environmentDetector;

    public function __construct()
    {
        parent::__construct();
        $this->installPath = storage_path('app/installed');
        $this->environmentDetector = new EnvironmentDetector();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $step = $this->argument('step');
        $payload = $this->option('payload');

        $this->info("Executing installation step: {$step}");
        $this->newLine();

        // Parse payload if provided
        $installData = null;
        if ($payload) {
            $installData = $this->parsePayload($payload);
            if (!$installData) {
                $this->error('Failed to parse payload');
                return 1;
            }
        }

        try {
            switch ($step) {
                case 'preflight':
                    return $this->runPreflightChecks();

                case 'update_env':
                    if (!$installData) {
                        $this->error('Payload required for update_env step');
                        $this->warn('Provide --payload with JSON containing db, admin, and app keys');
                        return 1;
                    }
                    return $this->updateEnvFile($installData);

                case 'test_db':
                    if ($installData && isset($installData['db'])) {
                        return $this->testDatabaseConnection($installData['db']);
                    } else {
                        // Use .env
                        return $this->testDatabaseFromEnv();
                    }

                case 'run_migrations':
                    return $this->runMigrations();

                case 'seed_database':
                    if (!$installData || !isset($installData['admin'])) {
                        $this->warn('No admin data provided, using defaults');
                        $installData['admin'] = [
                            'name' => 'Admin',
                            'email' => 'admin@pms.com',
                            'password' => 'password',
                        ];
                    }
                    return $this->seedDatabase($installData['admin']);

                case 'validate_menus':
                    return $this->validateMenusAndDisableDeadLinks();

                case 'enable_modules':
                    return $this->enableRequiredModules();

                case 'complete':
                    return $this->completeInstallation();

                default:
                    $this->error("Unknown step: {$step}");
                    $this->warn('Available steps: preflight, update_env, test_db, run_migrations, seed_database, enable_modules, validate_menus, complete');
                    return 1;
            }
        } catch (\Exception $e) {
            $this->error('Error executing step: ' . $e->getMessage());
            $this->error('File: ' . $e->getFile() . ':' . $e->getLine());
            Log::error('Install step error', [
                'step' => $step,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return 1;
        }
    }

    protected function parsePayload($payload): ?array
    {
        // Check if it's a file path
        if (file_exists($payload)) {
            $content = File::get($payload);
            $data = json_decode($content, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $data;
            }
        }

        // Try as JSON string
        $data = json_decode($payload, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $data;
        }

        $this->error('Invalid payload format. Expected JSON string or path to JSON file.');
        return null;
    }

    protected function runPreflightChecks(): int
    {
        $this->info('Running preflight checks...');
        $errors = [];

        $requiredDirs = [
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('framework/cache/data'),
            base_path('bootstrap/cache'),
        ];

        foreach ($requiredDirs as $dir) {
            if (!is_dir($dir)) {
                try {
                    File::makeDirectory($dir, 0755, true);
                    $this->line("✓ Created: {$dir}");
                } catch (\Exception $e) {
                    $errors[] = "Cannot create directory: {$dir}";
                    $this->error("✗ Failed to create: {$dir}");
                }
            } else {
                $this->line("✓ Exists: {$dir}");
            }
        }

        if (!is_writable(storage_path())) {
            $errors[] = 'Storage directory is not writable';
            $this->error('✗ Storage directory is not writable');
        } else {
            $this->line('✓ Storage directory is writable');
        }

        if (!is_writable(base_path('bootstrap/cache'))) {
            $errors[] = 'Bootstrap cache directory is not writable';
            $this->error('✗ Bootstrap cache directory is not writable');
        } else {
            $this->line('✓ Bootstrap cache directory is writable');
        }

        if (!empty($errors)) {
            $this->newLine();
            $this->error('FAIL: Preflight checks failed');
            return 1;
        }

        $this->newLine();
        $this->info('PASS: Preflight checks completed');
        return 0;
    }

    protected function updateEnvFile($installData): int
    {
        $this->info('Updating .env file...');

        $envFile = base_path('.env');
        $envExample = base_path('.env.example');

        if (!File::exists($envFile)) {
            if (File::exists($envExample)) {
                File::copy($envExample, $envFile);
                $this->line('✓ Created .env from .env.example');
            } else {
                File::put($envFile, "APP_NAME=Laravel\nAPP_ENV=local\nAPP_KEY=\nAPP_DEBUG=true\nAPP_URL=http://localhost\n\nLOG_CHANNEL=stack\nLOG_LEVEL=debug\n\nDB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_PORT=3306\nDB_DATABASE=\nDB_USERNAME=\nDB_PASSWORD=\n\nCACHE_DRIVER=file\nSESSION_DRIVER=file\nQUEUE_CONNECTION=sync\n");
                $this->line('✓ Created minimal .env file');
            }
        }

        $envContent = File::get($envFile);

        // Update database config
        $envContent = $this->setOrAddEnvKey($envContent, 'DB_HOST', $installData['db']['host']);
        $envContent = $this->setOrAddEnvKey($envContent, 'DB_PORT', $installData['db']['port']);
        $envContent = $this->setOrAddEnvKey($envContent, 'DB_DATABASE', $installData['db']['database']);
        $envContent = $this->setOrAddEnvKey($envContent, 'DB_USERNAME', $installData['db']['username']);
        $envContent = $this->setOrAddEnvKey($envContent, 'DB_PASSWORD', $installData['db']['password'] ?? '');

        // Update app config
        if (isset($installData['app'])) {
            $envContent = $this->setOrAddEnvKey($envContent, 'APP_NAME', $installData['app']['name'] ?? 'Laravel', true);
            $envContent = $this->setOrAddEnvKey($envContent, 'APP_URL', $installData['app']['url'] ?? 'http://localhost');
        }

        File::put($envFile, $envContent);
        $this->line('✓ .env file updated');

        // Generate app key if needed
        try {
            Artisan::call('key:generate', ['--force' => true]);
            $this->line('✓ Application key generated');
        } catch (\Exception $e) {
            $this->warn('Key generation: ' . $e->getMessage());
        }

        // Clear caches
        try {
            Artisan::call('config:clear');
            $this->line('✓ Configuration cache cleared');
        } catch (\Exception $e) {
            $this->warn('Config clear: ' . $e->getMessage());
        }

        $this->newLine();
        $this->info('PASS: Environment file updated');
        return 0;
    }

    protected function setOrAddEnvKey(string $envContent, string $key, string $value, bool $quoted = false): string
    {
        $escapedValue = $quoted ? '"' . addslashes($value) . '"' : $value;

        if (preg_match('/^' . preg_quote($key, '/') . '=.*$/m', $envContent)) {
            $envContent = preg_replace(
                '/^' . preg_quote($key, '/') . '=.*$/m',
                $key . '=' . $escapedValue,
                $envContent
            );
        } else {
            $envContent .= "\n" . $key . '=' . $escapedValue;
        }

        return $envContent;
    }

    protected function testDatabaseConnection($dbData): int
    {
        $this->info('Testing database connection...');

        $connection = [
            'driver' => 'mysql',
            'host' => $dbData['host'],
            'port' => $dbData['port'],
            'database' => $dbData['database'],
            'username' => $dbData['username'],
            'password' => $dbData['password'] ?? '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ];

        config(['database.connections.test' => $connection]);
        
        try {
            DB::connection('test')->getPdo();
            $this->line('✓ Database connection successful');
            $this->newLine();
            $this->info('PASS: Database connection verified');
            return 0;
        } catch (\Exception $e) {
            $this->error('✗ Database connection failed: ' . $e->getMessage());
            $this->newLine();
            $this->error('FAIL: Database connection failed');
            return 1;
        }
    }

    protected function testDatabaseFromEnv(): int
    {
        $this->info('Testing database connection from .env...');
        
        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
            $this->line('✓ Database connection successful');
            $this->newLine();
            $this->info('PASS: Database connection verified');
            return 0;
        } catch (\Exception $e) {
            $this->error('✗ Database connection failed: ' . $e->getMessage());
            $this->newLine();
            $this->error('FAIL: Database connection failed');
            return 1;
        }
    }

    protected function runMigrations(): int
    {
        $this->info('Running database migrations...');
        
        try {
            Artisan::call('migrate', ['--force' => true]);
            $this->line('✓ Migrations completed');
            $this->newLine();
            $this->info('PASS: Migrations completed');
            return 0;
        } catch (\Exception $e) {
            $this->error('✗ Migration failed: ' . $e->getMessage());
            $this->newLine();
            $this->error('FAIL: Migration failed');
            return 1;
        }
    }

    protected function seedDatabase($adminData): int
    {
        $this->info('Seeding database...');

        try {
            // Run RolePermissionSeeder
            Artisan::call('db:seed', ['--class' => 'RolePermissionSeeder', '--force' => true]);
            $this->line('✓ RolePermissionSeeder completed');

            // Update or create admin user
            $admin = User::where('email', 'admin@pms.com')->first();
            if ($admin) {
                $admin->update([
                    'name' => $adminData['name'],
                    'email' => $adminData['email'],
                    'password' => Hash::make($adminData['password']),
                ]);
                $this->line('✓ Admin user updated');
            } else {
                $admin = User::create([
                    'name' => $adminData['name'],
                    'email' => $adminData['email'],
                    'password' => Hash::make($adminData['password']),
                    'email_verified_at' => now(),
                ]);
                $this->line('✓ Admin user created');
            }

            $superAdminRole = Role::where('name', 'Super Admin')->first();
            if ($superAdminRole) {
                $admin->assignRole($superAdminRole);
                $this->line('✓ Super Admin role assigned');
            }

            // Run other seeders
            try {
                Artisan::call('db:seed', ['--class' => 'LanguageSeeder', '--force' => true]);
                $this->line('✓ LanguageSeeder completed');
            } catch (\Exception $e) {
                $this->warn('LanguageSeeder: ' . $e->getMessage());
            }

            try {
                Artisan::call('db:seed', ['--class' => 'MenuSeeder', '--force' => true]);
                $this->line('✓ MenuSeeder completed');
            } catch (\Exception $e) {
                $this->warn('MenuSeeder: ' . $e->getMessage());
            }

            $this->newLine();
            $this->info('PASS: Database seeded');
            return 0;
        } catch (\Exception $e) {
            $this->error('✗ Seeding failed: ' . $e->getMessage());
            $this->newLine();
            $this->error('FAIL: Seeding failed');
            return 1;
        }
    }

    protected function validateMenusAndDisableDeadLinks(): int
    {
        $this->info('Validating menus and disabling dead links...');

        $disabled = [];
        $checked = 0;

        $routePrefixToModule = [
            'admin.ecommerce.' => 'Ecommerce',
            'customer.' => 'Ecommerce',
            'superadmin.' => 'MultiStore',
            'store.' => 'MultiStore',
        ];

        try {
            $menus = Menu::query()
                ->whereNotNull('route')
                ->where('route', '!=', '')
                ->get();

            foreach ($menus as $menu) {
                $checked++;
                $routeName = trim((string) $menu->route);

                // Skip URL paths (not route names)
                if (str_contains($routeName, '/') && !str_contains($routeName, '.')) {
                    continue;
                }

                // Check if route requires a specific module
                $requiredModule = null;
                foreach ($routePrefixToModule as $prefix => $moduleName) {
                    if (str_starts_with($routeName, $prefix)) {
                        $requiredModule = $moduleName;
                        break;
                    }
                }

                // Check module status if required
                $moduleOk = true;
                if ($requiredModule) {
                    $moduleOk = ModuleHelper\moduleEnabled($requiredModule);
                }

                // Check if route exists
                $routeOk = \Illuminate\Support\Facades\Route::has($routeName);

                // If route doesn't exist or module is disabled, disable the menu item
                if (!$routeOk || !$moduleOk) {
                    $menu->is_active = 0;
                    $menu->save();

                    $disabled[] = [
                        'menu_id' => $menu->id,
                        'name' => $menu->name ?? null,
                        'route' => $routeName,
                        'reason' => trim((!$moduleOk ? 'module disabled/missing' : '') . ' ' . (!$routeOk ? 'route missing' : '')),
                    ];

                    $this->warn("  ✗ Disabled: {$menu->name} ({$routeName}) - " . trim((!$moduleOk ? 'module disabled' : '') . ' ' . (!$routeOk ? 'route missing' : '')));
                } else {
                    $this->line("  ✓ OK: {$menu->name} ({$routeName})");
                }
            }

            $this->newLine();
            $this->info("Menu validation completed:");
            $this->line("  Checked: {$checked}");
            $this->line("  Disabled: " . count($disabled));
            $this->newLine();
            $this->info('PASS: Menu validation completed');
            return 0;
        } catch (\Exception $e) {
            $this->error('✗ Menu validation failed: ' . $e->getMessage());
            $this->newLine();
            $this->error('FAIL: Menu validation failed');
            return 1;
        }
    }

    protected function enableRequiredModules(): int
    {
        $this->info('Enabling required modules...');

        try {
            // Use ModuleRecord (database model) instead of Module facade
            $ecommerceModule = \App\Models\ModuleRecord::where('alias', 'ecommerce')->first();
            
            if ($ecommerceModule) {
                $ecommerceModule->update(['is_enabled' => true]);
                $this->line('✓ Ecommerce module enabled');
            } else {
                $this->warn('Ecommerce module not found in database');
            }

            // Try to enable via Nwidart if available
            try {
                if (class_exists(\Nwidart\Modules\Facades\Module::class)) {
                    Artisan::call('module:migrate', ['--force' => true]);
                    $this->line('✓ Module migrations completed');
                }
            } catch (\Exception $e) {
                $this->warn('Module migrations: ' . $e->getMessage());
            }

            $this->newLine();
            $this->info('PASS: Required modules enabled');
            return 0;
        } catch (\Exception $e) {
            $this->error('✗ Module enabling failed: ' . $e->getMessage());
            $this->newLine();
            $this->error('FAIL: Module enabling failed');
            return 1;
        }
    }

    protected function completeInstallation(): int
    {
        $this->info('Completing installation...');

        try {
            // Set installation status
            Setting::set('app.installed', 'true', 'app', 'Application installation status');
            $this->line('✓ Installation status set');

            // Create file lock
            File::put($this->installPath, now()->toDateTimeString());
            $this->line('✓ Installation lock file created');

            // Clear caches
            try {
                Artisan::call('optimize:clear');
                $this->line('✓ Caches cleared');
            } catch (\Exception $e) {
                $this->warn('Cache clear: ' . $e->getMessage());
            }

            $this->newLine();
            $this->info('PASS: Installation completed successfully!');
            return 0;
        } catch (\Exception $e) {
            $this->error('✗ Installation completion failed: ' . $e->getMessage());
            $this->newLine();
            $this->error('FAIL: Installation completion failed');
            return 1;
        }
    }
}
