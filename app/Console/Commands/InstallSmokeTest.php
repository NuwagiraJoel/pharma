<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class InstallSmokeTest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'install:smoke-test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run a comprehensive smoke test of installation (database, migrations, seeders, menu validation, routes)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Running installation smoke test...');
        $this->newLine();

        $results = [];
        $overallPass = true;

        // 1. Test database connection
        $this->info('1. Testing database connection...');
        $result = Artisan::call('install:test-database');
        $results['database'] = $result === 0;
        $overallPass = $overallPass && ($result === 0);
        $this->newLine();

        if (!$results['database']) {
            $this->error('Database test failed. Aborting smoke test.');
            return 1;
        }

        // 2. Run migrations
        $this->info('2. Running migrations...');
        if ($this->shouldSkipMigrations()) {
            $this->line('↷ Migrations skipped (existing install detected)');
            $results['migrations'] = true;
        } else {
            try {
                Artisan::call('migrate', ['--force' => true]);
                $this->line('✓ Migrations completed');
                $results['migrations'] = true;
            } catch (\Exception $e) {
                $message = $e->getMessage();
                if ($this->isAlreadyMigratedError($message)) {
                    $this->warn('⚠ Migrations already applied (table exists). Treating as OK.');
                    $results['migrations'] = true;
                } else {
                    $this->error('✗ Migrations failed: ' . $message);
                    $results['migrations'] = false;
                    $overallPass = false;
                }
            }
        }
        $this->newLine();

        // 3. Run seeders
        $this->info('3. Running database seeders...');
        try {
            Artisan::call('db:seed', ['--force' => true]);
            $this->line('✓ Seeders completed');
            $results['seeders'] = true;
        } catch (\Exception $e) {
            $this->error('✗ Seeders failed: ' . $e->getMessage());
            $results['seeders'] = false;
            $overallPass = false;
        }
        $this->newLine();

        // 4. Menu validation
        $this->info('4. Validating menus...');
        $result = Artisan::call('install:execute-step', ['step' => 'validate_menus']);
        $results['menu_validation'] = $result === 0;
        $overallPass = $overallPass && ($result === 0);
        $this->newLine();

        // 5. Check key routes
        $this->info('5. Checking key routes...');
        $keyRoutes = [
            'dashboard',
            'login',
            'install.welcome',
        ];

        $routesOk = true;
        foreach ($keyRoutes as $routeName) {
            if (Route::has($routeName)) {
                $this->line("  ✓ Route '{$routeName}' exists");
            } else {
                $this->warn("  ✗ Route '{$routeName}' missing");
                $routesOk = false;
            }
        }

        $results['routes'] = $routesOk;
        $overallPass = $overallPass && $routesOk;
        $this->newLine();

        // Summary
        $this->info('=== Smoke Test Summary ===');
        $this->newLine();

        foreach ($results as $test => $passed) {
            $status = $passed ? 'PASS' : 'FAIL';
            $icon = $passed ? '✓' : '✗';
            $this->line("{$icon} {$test}: {$status}");
        }

        $this->newLine();

        if ($overallPass) {
            $this->info('PASS: All smoke tests passed!');
            return 0;
        } else {
            $this->error('FAIL: Some smoke tests failed. Please review the output above.');
            return 1;
        }
    }

    /**
     * Skip migrations if the app appears already installed.
     */
    protected function shouldSkipMigrations(): bool
    {
        try {
            if (class_exists(\App\Models\Setting::class) && \App\Models\Setting::isInstalled()) {
                return true;
            }
        } catch (\Throwable $e) {
            // Ignore and fall back to migrations table check.
        }

        try {
            if (Schema::hasTable('migrations')) {
                $count = DB::table('migrations')->count();
                return $count > 0;
            }
        } catch (\Throwable $e) {
            // If we can't check, don't skip.
        }

        return false;
    }

    /**
     * Detect "table already exists" errors to keep smoke test idempotent.
     */
    protected function isAlreadyMigratedError(string $message): bool
    {
        return str_contains($message, 'already exists')
            || str_contains($message, 'Base table or view already exists')
            || str_contains($message, 'SQLSTATE[42S01]');
    }
}
