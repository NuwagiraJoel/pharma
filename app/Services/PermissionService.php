<?php

namespace App\Services;

use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PermissionService
{
    /**
     * Register permissions for a module/add-on
     * 
     * @param string $moduleName The name of the module (e.g., 'HRM', 'E-commerce')
     * @param array $permissions Array of permission names to register
     * @param string|null $category Optional category name for grouping
     * @return array Array of created/updated Permission models
     */
    public function registerModulePermissions(string $moduleName, array $permissions, ?string $category = null): array
    {
        // CRITICAL: Don't access database if application is not installed
        $installPath = storage_path('app/installed');
        if (!file_exists($installPath)) {
            // Application not installed - skip permission registration
            return [];
        }
        
        // CRITICAL: Enhanced database bootstrapping check
        // Use DB::connection()->getPdo() inside try-catch to ensure app doesn't crash
        try {
            if (!app()->bound('db')) {
                return [];
            }
            
            // Test database connection with getPdo() - this will throw if DB is not ready
            \Illuminate\Support\Facades\DB::connection()->getPdo();
            
            // Additional check: verify database is actually connected and responsive
            \Illuminate\Support\Facades\DB::select('SELECT 1');
        } catch (\Exception $e) {
            // Database not available or not connected - skip permission registration
            // This prevents crashes on uninstalled cPanel accounts
            return [];
        }
        
        // Check if permissions table exists
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('permissions')) {
                // Permissions table doesn't exist yet - skip registration
                return [];
            }
        } catch (\Exception $e) {
            // Can't check table - skip registration
            return [];
        }
        
        // Reset cached permissions (only if database is available)
        try {
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        } catch (\Exception $e) {
            // Cache clearing failed - continue anyway
        }
        
        $createdPermissions = [];
        $category = $category ?? $moduleName;
        
        foreach ($permissions as $permission) {
            // Ensure permission name includes module prefix for consistency
            $permissionName = $this->normalizePermissionName($permission, $moduleName);
            
            try {
                $permissionModel = Permission::firstOrCreate(
                    ['name' => $permissionName],
                    [
                        'guard_name' => 'web',
                        // Store module info in a way that can be retrieved later
                        // Note: Spatie doesn't have a built-in way to store metadata,
                        // but we can use naming conventions or extend the model
                    ]
                );
                
                $createdPermissions[] = $permissionModel;
                
                Log::info("Permission registered: {$permissionName} for module: {$moduleName}");
            } catch (\Exception $e) {
                Log::error("Failed to register permission: {$permissionName}", [
                    'error' => $e->getMessage(),
                    'module' => $moduleName
                ]);
            }
        }
        
        // Clear permission cache (only if cache is available)
        try {
            Cache::forget('spatie.permission.cache');
        } catch (\Exception $e) {
            // Cache clearing failed - ignore
        }
        
        return $createdPermissions;
    }

    /**
     * Unregister permissions for a module/add-on
     * 
     * @param string $moduleName The name of the module
     * @param array $permissions Array of permission names to remove
     * @return bool Success status
     */
    public function unregisterModulePermissions(string $moduleName, array $permissions): bool
    {
        // CRITICAL: Don't access database if application is not installed
        $installPath = storage_path('app/installed');
        if (!file_exists($installPath)) {
            return false;
        }
        
        // CRITICAL: Check if database is available
        try {
            if (!app()->bound('db')) {
                return false;
            }
            
            \Illuminate\Support\Facades\DB::connection()->getPdo();
            
            if (!\Illuminate\Support\Facades\Schema::hasTable('permissions')) {
                return false;
            }
        } catch (\Exception $e) {
            return false;
        }
        
        try {
            foreach ($permissions as $permission) {
                $permissionName = $this->normalizePermissionName($permission, $moduleName);
                Permission::where('name', $permissionName)->delete();
            }
            
            // Reset cached permissions
            try {
                app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
                Cache::forget('spatie.permission.cache');
            } catch (\Exception $e) {
                // Cache clearing failed - continue anyway
            }
            
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to unregister permissions for module: {$moduleName}", [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Get all permissions grouped by module/category
     * Automatically discovers permissions from installed modules
     * 
     * @return array Grouped permissions
     */
    public function getGroupedPermissions(): array
    {
        // CRITICAL: Don't access database if application is not installed
        $installPath = storage_path('app/installed');
        if (!file_exists($installPath)) {
            return [];
        }
        
        // CRITICAL: Check if database is available
        try {
            if (!app()->bound('db')) {
                return [];
            }
            
            \Illuminate\Support\Facades\DB::connection()->getPdo();
            
            if (!\Illuminate\Support\Facades\Schema::hasTable('permissions')) {
                return [];
            }
        } catch (\Exception $e) {
            return [];
        }
        
        // First, discover and register permissions from installed modules
        $this->discoverModulePermissions();
        
        try {
            $permissions = Permission::all();
            $grouped = [];
            
            foreach ($permissions as $permission) {
                $category = $this->extractCategory($permission->name);
                
                if (!isset($grouped[$category])) {
                    $grouped[$category] = [];
                }
                
                $grouped[$category][] = $permission;
            }
            
            // Sort categories
            ksort($grouped);
            
            return $grouped;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Discover and register permissions from all installed modules
     * Scans Modules/ directory for module.json files and registers permissions
     * 
     * @return array Array of discovered permissions
     */
    public function discoverModulePermissions(): array
    {
        // CRITICAL: Don't access database if application is not installed
        $installPath = storage_path('app/installed');
        if (!file_exists($installPath)) {
            return [];
        }
        
        // CRITICAL: Check if database is available
        try {
            if (!app()->bound('db')) {
                return [];
            }
            
            \Illuminate\Support\Facades\DB::connection()->getPdo();
            
            if (!\Illuminate\Support\Facades\Schema::hasTable('modules') || 
                !\Illuminate\Support\Facades\Schema::hasTable('permissions')) {
                return [];
            }
        } catch (\Exception $e) {
            return [];
        }
        
        // CRITICAL: Only use app/Modules as module source (not Modules/)
        $modulesPath = base_path('app/Modules');
        $discoveredPermissions = [];
        
        if (!is_dir($modulesPath)) {
            return $discoveredPermissions;
        }
        
        $directories = array_filter(glob($modulesPath . '/*'), 'is_dir');
        
        foreach ($directories as $moduleDir) {
            $moduleName = basename($moduleDir);
            $moduleJsonPath = $moduleDir . '/module.json';
            
            if (!file_exists($moduleJsonPath)) {
                continue;
            }
            
            try {
                $moduleData = json_decode(file_get_contents($moduleJsonPath), true);
                
                // Check if module is enabled
                $module = \App\Models\ModuleRecord::where('alias', strtolower($moduleName))->first();
                if (!$module || !$module->is_enabled) {
                    continue; // Skip disabled modules
                }
                
                // Discover permissions from module.json
                if (isset($moduleData['permissions']) && is_array($moduleData['permissions'])) {
                    $modulePermissions = $this->registerModulePermissions(
                        $moduleData['name'] ?? $moduleName,
                        $moduleData['permissions'],
                        $moduleData['name'] ?? $moduleName
                    );
                    
                    $discoveredPermissions = array_merge($discoveredPermissions, $modulePermissions);
                    
                    Log::info("Discovered permissions for module: {$moduleName}", [
                        'count' => count($moduleData['permissions'])
                    ]);
                }
            } catch (\Exception $e) {
                Log::warning("Failed to discover permissions from module: {$moduleName}", [
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        return $discoveredPermissions;
    }

    /**
     * Get permissions for a specific module
     * 
     * @param string $moduleName The name of the module
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getModulePermissions(string $moduleName): \Illuminate\Database\Eloquent\Collection
    {
        $prefix = strtolower(str_replace([' ', '-'], ['', '_'], $moduleName));
        
        return Permission::where('name', 'like', "{$prefix}.%")
            ->orWhere('name', 'like', "{$prefix}-%")
            ->get();
    }

    /**
     * Normalize permission name with module prefix
     * 
     * @param string $permission The permission name
     * @param string $moduleName The module name
     * @return string Normalized permission name
     */
    private function normalizePermissionName(string $permission, string $moduleName): string
    {
        // If permission already has a prefix, use it as is
        if (str_contains($permission, '.')) {
            return $permission;
        }
        
        // Otherwise, add module prefix
        $modulePrefix = strtolower(str_replace([' ', '-'], ['', '_'], $moduleName));
        return "{$modulePrefix}.{$permission}";
    }

    /**
     * Extract category from permission name
     * 
     * @param string $permissionName The permission name
     * @return string Category name
     */
    private function extractCategory(string $permissionName): string
    {
        // Try dot notation first (e.g., "module.action")
        if (str_contains($permissionName, '.')) {
            $parts = explode('.', $permissionName);
            return ucfirst($parts[0]);
        }
        
        // Try dash notation (e.g., "action-module")
        if (str_contains($permissionName, '-')) {
            $parts = explode('-', $permissionName);
            $verbs = ['create', 'edit', 'view', 'delete', 'manage'];
            
            if (in_array($parts[0], $verbs) && count($parts) >= 2) {
                return ucfirst($parts[1]);
            }
            
            return ucfirst($parts[0]);
        }
        
        // Default to "Other"
        return 'Other';
    }

    /**
     * Check if a module's permissions are registered
     * 
     * @param string $moduleName The name of the module
     * @return bool
     */
    public function hasModulePermissions(string $moduleName): bool
    {
        return $this->getModulePermissions($moduleName)->count() > 0;
    }
}

