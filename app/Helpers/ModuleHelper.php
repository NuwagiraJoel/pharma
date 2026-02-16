<?php

/**
 * Module Helper Functions
 * 
 * Provides helper functions for module detection and status checking
 * that work with both Nwidart Modules facade and database modules table
 */

namespace App\Helpers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Nwidart\Modules\Facades\Module as NwModule;

/**
 * Check if a module is enabled
 * 
 * This function handles the naming conflict between:
 * - Nwidart\Modules\Facades\Module (facade for nwidart/laravel-modules)
 * - App\Models\ModuleRecord (database model for modules table)
 * 
 * @param string $name Module name (e.g., 'Ecommerce', 'MultiStore')
 * @return bool
 */
function moduleEnabled(string $name): bool
{
    // 1) First try: if nwidart is installed and module exists, trust it
    try {
        if (class_exists(NwModule::class)) {
            $module = NwModule::find($name);
            if ($module && $module->isEnabled()) {
                return true;
            }
        }
    } catch (\Throwable $e) {
        // Nwidart not available or error - continue to fallback
    }

    // 2) Fallback: check DB modules table if present
    try {
        if (Schema::hasTable('modules')) {
            $moduleRecord = \App\Models\ModuleRecord::query()
                ->where(function ($query) use ($name) {
                    $query->where('alias', strtolower($name))
                          ->orWhere('alias', strtolower(Str::kebab($name)))
                          ->orWhere('name', $name);
                })
                ->where('is_enabled', 1)
                ->exists();
            
            return $moduleRecord;
        }
    } catch (\Throwable $e) {
        // Database not available or error - return false
    }

    return false;
}

