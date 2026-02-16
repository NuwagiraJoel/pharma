<?php

if (!function_exists('register_module_permissions')) {
    /**
     * Helper function to register permissions for a module/add-on
     * 
     * Usage in module service provider:
     * register_module_permissions('HRM', [
     *     'employees.create',
     *     'employees.edit',
     *     'employees.view',
     *     'employees.delete',
     *     'departments.manage',
     * ]);
     * 
     * @param string $moduleName The name of the module
     * @param array $permissions Array of permission names
     * @param string|null $category Optional category name
     * @return array Array of created Permission models
     */
    function register_module_permissions(string $moduleName, array $permissions, ?string $category = null): array
    {
        $permissionService = app(\App\Services\PermissionService::class);
        return $permissionService->registerModulePermissions($moduleName, $permissions, $category);
    }
}

if (!function_exists('unregister_module_permissions')) {
    /**
     * Helper function to unregister permissions for a module/add-on
     * 
     * @param string $moduleName The name of the module
     * @param array $permissions Array of permission names to remove
     * @return bool Success status
     */
    function unregister_module_permissions(string $moduleName, array $permissions): bool
    {
        $permissionService = app(\App\Services\PermissionService::class);
        return $permissionService->unregisterModulePermissions($moduleName, $permissions);
    }
}

