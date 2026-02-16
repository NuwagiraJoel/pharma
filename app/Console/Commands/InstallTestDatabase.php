<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;

class InstallTestDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'install:test-database';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test database connection using current .env configuration';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Testing database connection...');
        $this->newLine();

        try {
            // Get database configuration from .env
            $connection = config('database.default', 'mysql');
            $config = config("database.connections.{$connection}");

            if (!$config) {
                $this->error('FAIL: No database configuration found');
                $this->warn('Please ensure DB_CONNECTION, DB_HOST, DB_DATABASE, DB_USERNAME are set in .env');
                return 1;
            }

            // Display connection details (hide password)
            $this->line('Connection: ' . $connection);
            $this->line('Host: ' . ($config['host'] ?? 'not set'));
            $this->line('Port: ' . ($config['port'] ?? '3306'));
            $this->line('Database: ' . ($config['database'] ?? 'not set'));
            $this->line('Username: ' . ($config['username'] ?? 'not set'));
            $this->line('Password: ' . (isset($config['password']) && $config['password'] ? '***' : '(empty)'));
            $this->newLine();

            // Test PDO connection
            $this->info('Attempting to connect...');
            $pdo = DB::connection()->getPdo();
            $this->info('✓ PDO connection established');

            // Test simple query
            $this->info('Testing query execution...');
            $result = DB::select('SELECT 1 as test');
            if (isset($result[0]->test) && $result[0]->test == 1) {
                $this->info('✓ Query executed successfully');
            } else {
                $this->error('FAIL: Query returned unexpected result');
                return 1;
            }

            // Get database version
            try {
                $version = DB::select('SELECT VERSION() as version');
                if (isset($version[0]->version)) {
                    $this->line('Database version: ' . $version[0]->version);
                }
            } catch (\Exception $e) {
                // Ignore version check errors
            }

            $this->newLine();
            $this->info('PASS: Database connection successful!');
            return 0;

        } catch (\PDOException $e) {
            $this->newLine();
            $this->error('FAIL: Database connection failed');
            $this->error('Error: ' . $e->getMessage());
            $this->newLine();
            $this->warn('Please check:');
            $this->line('  - Database server is running');
            $this->line('  - Database credentials in .env are correct');
            $this->line('  - Database exists');
            $this->line('  - User has proper permissions');
            return 1;
        } catch (\Exception $e) {
            $this->newLine();
            $this->error('FAIL: Unexpected error');
            $this->error('Error: ' . $e->getMessage());
            return 1;
        }
    }
}

