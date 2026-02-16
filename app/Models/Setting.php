<?php

/**
 * Medicine Care - Pharmacy Management System
 * * This file is part of the Medicine Care PMS project.
 *
 * @package    MedicineCare
 * @author     Masud Hossen <https://codecanyon.net/user/ayaantec>
 * @copyright  2025 Masud Hossen (ayaantec)
 * @license    Envato Market Regular/Extended License
 * @version    2.0.0
 * @link       https://codecanyon.net/user/ayaantec
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'description',
    ];

    public $timestamps = true;

    public static function get(string $key, $default = null)
    {
        try {
            // CRITICAL: Check if database connection resolver is available
            // This prevents "Call to a member function connection() on null" errors
            if (static::getConnectionResolver() === null) {
                return $default;
            }
            
            return static::where('key', $key)->value('value') ?? $default;
        } catch (\Exception $e) {
            // Database not available - return default
            return $default;
        } catch (\Throwable $e) {
            // Catch any other errors (including null pointer exceptions)
            return $default;
        }
    }

    public static function set(string $key, $value, string $group = null, string $description = null)
    {
        try {
            // CRITICAL: Check if database connection resolver is available
            if (static::getConnectionResolver() === null) {
                return null;
            }
            
            return static::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'group' => $group,
                    'description' => $description,
                ]
            );
        } catch (\Exception $e) {
            // Database not available - return null
            return null;
        } catch (\Throwable $e) {
            // Catch any other errors
            return null;
        }
    }

    /**
     * Check if application is installed
     * Uses database settings table as single source of truth
     * CRITICAL: Handles database connection errors gracefully
     * CRITICAL: Safe to call during early bootstrap (service provider registration)
     * CRITICAL: For already-installed systems, checks multiple indicators
     */
    public static function isInstalled(): bool
    {
        // First check file lock (fastest check, no DB required)
        $installPath = storage_path('app/installed');
        if (File::exists($installPath)) {
            return true;
        }
        
        // CRITICAL: Don't try database if connection resolver is not available
        // This prevents fatal errors during early bootstrap
        if (static::getConnectionResolver() === null) {
            return false;
        }
        
        // CRITICAL: Don't try database if service is not bound
        if (!app()->bound('db')) {
            return false;
        }
        
        try {
            // Check if database connection can be established
            try {
                \Illuminate\Support\Facades\DB::connection()->getPdo();
            } catch (\Exception $e) {
                // Database connection not available
                return false;
            }
            
            // For already-installed systems: check if users table exists and has data
            // This handles systems installed before the settings table was added
            if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                try {
                    $userCount = \Illuminate\Support\Facades\DB::table('users')->count();
                    if ($userCount > 0) {
                        // System has users - treat as installed
                        // Also set the setting if settings table exists
                        if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                            try {
                                static::set('app.installed', 'true', 'app', 'Application installation status');
                            } catch (\Exception $e) {
                                // Ignore - setting might already exist
                            }
                        }
                        return true;
                    }
                } catch (\Exception $e) {
                    // Can't check users - continue to settings check
                }
            }
            
            // Check settings table for explicit installation flag
            if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                $installed = static::get('app.installed', 'false');
                return $installed === 'true' || $installed === '1';
            }
            
            return false;
        } catch (\Throwable $e) {
            // Catch any errors (including null pointer exceptions, database errors, etc.)
            return false;
        }
    }
}
