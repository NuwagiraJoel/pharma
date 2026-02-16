<?php

namespace App\Console\Commands;

use App\Models\Menu;
use App\Models\ModuleRecord;
use App\Services\EnvironmentDetector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class InstallProductionCheck extends Command
{
    protected $signature = 'install:production-check';
    protected $description = 'Run a production readiness audit for installation and hosting';

    public function handle(): int
    {
        $results = [
            'pass' => [],
            'warn' => [],
            'fail' => [],
        ];
        $criticalFail = false;

        $addResult = function (string $level, string $message) use (&$results, &$criticalFail): void {
            $results[$level][] = $message;
            if ($level === 'fail') {
                $criticalFail = true;
            }
        };

        $this->info('Production Readiness Check');
        $this->line(str_repeat('-', 30));

        $this->checkEnvironment($addResult);
        $this->checkFilesAndFolders($addResult);
        $this->checkLaravelHealth($addResult);
        $this->checkDatabase($addResult);
        $this->checkModules($addResult);
        $this->checkHttpSmoke($addResult);

        $this->newLine();
        $this->line('PASS:');
        $this->printGroupedResults($results['pass']);
        $this->newLine();

        $this->line('WARN:');
        $this->printGroupedResults($results['warn']);
        $this->newLine();

        $this->line('FAIL:');
        $this->printGroupedResults($results['fail']);
        $this->newLine();

        $summary = sprintf(
            'SUMMARY: PASS=%d WARN=%d FAIL=%d',
            count($results['pass']),
            count($results['warn']),
            count($results['fail'])
        );
        $this->line($summary);

        return $criticalFail ? 1 : 0;
    }

    protected function printGroupedResults(array $items): void
    {
        if (empty($items)) {
            $this->line('  (none)');
            return;
        }

        foreach ($items as $item) {
            $this->line('  - ' . $item);
        }
    }

    protected function checkEnvironment(callable $addResult): void
    {
        $envFile = base_path('.env');
        if (!File::exists($envFile)) {
            $addResult('fail', 'Environment: .env is missing');
        } else {
            $addResult('pass', 'Environment: .env exists');
        }

        $appKey = (string) config('app.key', env('APP_KEY', ''));
        if (trim($appKey) === '' || trim($appKey) === 'base64:') {
            $addResult('fail', 'Environment: APP_KEY is missing or empty');
        } else {
            $addResult('pass', 'Environment: APP_KEY is set');
        }

        $appEnv = (string) env('APP_ENV', config('app.env', 'production'));
        if ($appEnv === 'production') {
            $addResult('pass', 'Environment: APP_ENV=production');
        } else {
            $addResult('warn', 'Environment: APP_ENV is not production (' . $appEnv . ')');
        }

        $appDebug = filter_var(env('APP_DEBUG', config('app.debug', false)), FILTER_VALIDATE_BOOLEAN);
        if ($appEnv === 'production' && $appDebug) {
            $addResult('fail', 'Environment: APP_DEBUG is true in production');
        } else {
            $addResult('pass', 'Environment: APP_DEBUG is false');
        }

        $appUrl = (string) env('APP_URL', config('app.url', ''));
        if ($appUrl === '') {
            $addResult('warn', 'Environment: APP_URL is empty');
        } else {
            $host = parse_url($appUrl, PHP_URL_HOST) ?? '';
            $isLocalHost = $host === 'localhost'
                || $host === '127.0.0.1'
                || $host === '::1'
                || str_contains($host, '.test')
                || str_contains($host, '.local');

            if ($appEnv === 'production' && $isLocalHost) {
                $addResult('fail', 'Environment: APP_URL points to localhost in production (' . $appUrl . ')');
            } else {
                $addResult('pass', 'Environment: APP_URL=' . $appUrl);
            }
        }
    }

    protected function checkFilesAndFolders(callable $addResult): void
    {
        if (is_writable(storage_path())) {
            $addResult('pass', 'Files: storage/ is writable');
        } else {
            $addResult('fail', 'Files: storage/ is not writable');
        }

        if (is_writable(base_path('bootstrap/cache'))) {
            $addResult('pass', 'Files: bootstrap/cache is writable');
        } else {
            $addResult('fail', 'Files: bootstrap/cache is not writable');
        }

        $manifestPath = public_path('build/manifest.json');
        if (File::exists($manifestPath)) {
            $addResult('pass', 'Files: public/build/manifest.json exists');
        } else {
            $addResult('fail', 'Files: public/build/manifest.json missing (run npm run build)');
        }

        $storageLink = public_path('storage');
        if (PHP_OS_FAMILY === 'Windows') {
            if (File::exists($storageLink)) {
                $addResult('pass', 'Files: public/storage exists (Windows)');
            } else {
                $addResult('warn', 'Files: public/storage missing (Windows requires manual storage:link)');
            }
        } else {
            if (is_link($storageLink)) {
                $addResult('pass', 'Files: public/storage symlink exists');
            } else {
                $addResult('warn', 'Files: public/storage symlink missing (run php artisan storage:link)');
            }
        }

        if (File::exists(base_path('.htaccess'))) {
            $addResult('pass', 'Files: root .htaccess exists');
        } else {
            $addResult('warn', 'Files: root .htaccess missing');
        }

        if (File::exists(public_path('.htaccess'))) {
            $addResult('pass', 'Files: public/.htaccess exists');
        } else {
            $addResult('warn', 'Files: public/.htaccess missing');
        }
    }

    protected function checkLaravelHealth(callable $addResult): void
    {
        $configCache = base_path('bootstrap/cache/config.php');
        if (File::exists($configCache)) {
            $addResult('pass', 'Laravel: config cache exists');
        } else {
            $addResult('warn', 'Laravel: config cache missing (run php artisan config:cache)');
        }

        $routeCache = glob(base_path('bootstrap/cache/routes*.php'));
        if (!empty($routeCache)) {
            $addResult('pass', 'Laravel: route cache exists');
        } else {
            $addResult('warn', 'Laravel: route cache missing (run php artisan route:cache)');
        }

        $viewCache = glob(storage_path('framework/views/*.php'));
        if (!empty($viewCache)) {
            $addResult('pass', 'Laravel: view cache exists');
        } else {
            $addResult('warn', 'Laravel: view cache missing (run php artisan view:cache)');
        }

        $requiredRoutes = [
            'dashboard',
            'admin.login',
            'install.welcome',
            'admin.ecommerce.dashboard',
        ];

        foreach ($requiredRoutes as $routeName) {
            if (Route::has($routeName)) {
                $addResult('pass', 'Routes: ' . $routeName . ' exists');
            } else {
                $addResult('fail', 'Routes: ' . $routeName . ' missing');
            }
        }

        $this->checkMenus($addResult);
    }

    protected function checkMenus(callable $addResult): void
    {
        try {
            $deadMenus = [];
            $checked = 0;

            $routePrefixToModule = [
                'admin.ecommerce.' => 'Ecommerce',
                'customer.' => 'Ecommerce',
                'superadmin.' => 'MultiStore',
                'store.' => 'MultiStore',
            ];

            $menus = Menu::query()
                ->whereNotNull('route')
                ->where('route', '!=', '')
                ->where('is_active', 1)
                ->get();

            foreach ($menus as $menu) {
                $checked++;
                $routeName = trim((string) $menu->route);

                if (str_contains($routeName, '/') && !str_contains($routeName, '.')) {
                    continue;
                }

                $requiredModule = null;
                foreach ($routePrefixToModule as $prefix => $moduleName) {
                    if (str_starts_with($routeName, $prefix)) {
                        $requiredModule = $moduleName;
                        break;
                    }
                }

                $moduleOk = true;
                if ($requiredModule) {
                $moduleOk = \App\Helpers\moduleEnabled($requiredModule);
                }

                $routeOk = Route::has($routeName);

                if (!$routeOk || !$moduleOk) {
                    $deadMenus[] = [
                        'name' => $menu->name ?? '(unnamed)',
                        'route' => $routeName,
                        'reason' => trim((!$moduleOk ? 'module disabled' : '') . ' ' . (!$routeOk ? 'route missing' : '')),
                    ];
                }
            }

            if ($checked === 0) {
                $addResult('warn', 'Menus: no active menus found to validate');
                return;
            }

            if (!empty($deadMenus)) {
                $addResult('fail', 'Menus: active menu has dead links (' . count($deadMenus) . ')');
                $limit = 25;
                $listed = 0;
                foreach ($deadMenus as $dead) {
                    $addResult(
                        'fail',
                        'Menus: ' . $dead['name'] . ' -> ' . $dead['route'] . ' (' . $dead['reason'] . ')'
                    );
                    $listed++;
                    if ($listed >= $limit) {
                        $addResult('fail', 'Menus: more dead links detected (list truncated)');
                        break;
                    }
                }
            } else {
                $addResult('pass', 'Menus: all active menu routes are valid');
            }
        } catch (\Throwable $e) {
            $addResult('warn', 'Menus: validation skipped (' . $e->getMessage() . ')');
        }
    }

    protected function checkDatabase(callable $addResult): void
    {
        try {
            DB::connection()->getPdo();
            $addResult('pass', 'Database: connection OK');
        } catch (\Throwable $e) {
            $addResult('fail', 'Database: connection failed (' . $e->getMessage() . ')');
            return;
        }

        $requiredTables = [
            'users',
            'settings',
            'menus',
            'permissions',
            'roles',
            'model_has_roles',
            'model_has_permissions',
            'role_has_permissions',
            'modules',
            'sessions',
        ];

        foreach ($requiredTables as $table) {
            try {
                if (Schema::hasTable($table)) {
                    $addResult('pass', 'Database: table exists (' . $table . ')');
                } else {
                    $addResult('fail', 'Database: table missing (' . $table . ')');
                }
            } catch (\Throwable $e) {
                $addResult('fail', 'Database: table check failed for ' . $table . ' (' . $e->getMessage() . ')');
            }
        }
    }

    protected function checkModules(callable $addResult): void
    {
        try {
            if (!Schema::hasTable('modules')) {
                $addResult('warn', 'Modules: modules table missing');
                return;
            }

            $modules = ModuleRecord::query()->orderBy('name')->get();
            if ($modules->isEmpty()) {
                $addResult('warn', 'Modules: no modules registered');
            }

            foreach ($modules as $module) {
                $status = $module->is_enabled ? 'enabled' : 'disabled';
                $level = $module->is_enabled ? 'pass' : 'warn';
                $addResult($level, 'Modules: ' . ($module->name ?? $module->alias) . ' (' . $status . ')');
            }

            if (!\App\Helpers\moduleEnabled('Ecommerce')) {
                $addResult('fail', 'Modules: Ecommerce module not enabled or not registered');
            }
        } catch (\Throwable $e) {
            $addResult('warn', 'Modules: status check failed (' . $e->getMessage() . ')');
        }
    }

    protected function checkHttpSmoke(callable $addResult): void
    {
        $detector = new EnvironmentDetector();
        if (!$detector->isLocalLike()) {
            $addResult('warn', 'HTTP: smoke check skipped (not local)');
            return;
        }

        if (!ini_get('allow_url_fopen')) {
            $addResult('warn', 'HTTP: smoke check skipped (allow_url_fopen disabled)');
            return;
        }

        $appUrl = (string) env('APP_URL', config('app.url', ''));
        if ($appUrl === '') {
            $addResult('warn', 'HTTP: smoke check skipped (APP_URL missing)');
            return;
        }

        $host = parse_url($appUrl, PHP_URL_HOST) ?? '';
        $isLocalHost = $host === 'localhost'
            || $host === '127.0.0.1'
            || $host === '::1'
            || str_contains($host, '.test')
            || str_contains($host, '.local');
        if (!$isLocalHost) {
            $addResult('warn', 'HTTP: smoke check skipped (APP_URL not local)');
            return;
        }

        $targets = [
            'install' => rtrim($appUrl, '/') . '/install',
            'admin.login' => rtrim($appUrl, '/') . '/admin/login',
        ];

        foreach ($targets as $label => $url) {
            $status = $this->getHttpStatus($url);
            if ($status >= 200 && $status < 400) {
                $addResult('pass', 'HTTP: ' . $label . ' reachable (' . $status . ')');
            } else {
                $addResult('warn', 'HTTP: ' . $label . ' not reachable (' . ($status ?: 'no response') . ')');
            }
        }
    }

    protected function getHttpStatus(string $url): int
    {
        $context = stream_context_create([
            'http' => [
                'timeout' => 3,
                'ignore_errors' => true,
            ],
        ]);

        $headers = @get_headers($url, true, $context);
        if (!$headers || !is_array($headers)) {
            return 0;
        }

        $statusLine = $headers[0] ?? '';
        if (is_array($statusLine)) {
            $statusLine = $statusLine[0] ?? '';
        }

        if (preg_match('/\s(\d{3})\s/', (string) $statusLine, $matches)) {
            return (int) $matches[1];
        }

        return 0;
    }
}
