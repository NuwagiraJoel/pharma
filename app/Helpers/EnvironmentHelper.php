<?php

namespace App\Helpers;

/**
 * Environment Helper
 * Provides environment detection and configuration utilities
 */
class EnvironmentHelper
{
    /**
     * Detect if running on localhost/local environment
     * 
     * @return bool
     */
    public static function isLocal(): bool
    {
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
     * Check if database is connected and ready
     * 
     * @return bool
     */
    public static function isDatabaseReady(): bool
    {
        try {
            if (!app()->bound('db')) {
                return false;
            }
            
            \Illuminate\Support\Facades\DB::connection()->getPdo();
            
            // Check if basic tables exist
            $tables = ['migrations', 'users', 'settings'];
            foreach ($tables as $table) {
                if (!\Illuminate\Support\Facades\Schema::hasTable($table)) {
                    return false;
                }
            }
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Check if application is installed
     * 
     * @return bool
     */
    public static function isInstalled(): bool
    {
        return file_exists(storage_path('app/installed'));
    }
    
    /**
     * Get asset pathing strategy (Vite dev server vs production)
     * 
     * @return string 'dev' or 'production'
     */
    public static function getAssetStrategy(): string
    {
        if (self::isLocal()) {
            // Check if Vite dev server is running (hot file exists)
            $hotFile = public_path('hot');
            if (file_exists($hotFile)) {
                return 'dev';
            }
        }
        
        // Production: use compiled assets
        return 'production';
    }
}

