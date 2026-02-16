<?php

namespace App\Services;

use App\Models\ModuleRecord;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;

class ModuleHookService
{
    /**
     * Get menu items from all enabled modules
     */
    public function getModuleMenuItems(): array
    {
        return Cache::remember('module_menu_items', 3600, function () {
            $menuItems = [];
            
            $enabledModules = ModuleRecord::enabled()->get();
            
            foreach ($enabledModules as $module) {
                if (!$module->path || !File::exists($module->path)) {
                    continue;
                }
                
                $moduleJsonPath = $module->path . '/module.json';
                
                if (!File::exists($moduleJsonPath)) {
                    continue;
                }
                
                try {
                    $moduleData = json_decode(File::get($moduleJsonPath), true);
                    
                    // Check if module has menu items defined
                    if (isset($moduleData['menus']) && is_array($moduleData['menus'])) {
                        foreach ($moduleData['menus'] as $menuItem) {
                            $menuItems[] = [
                                'module' => $module->name,
                                'name' => $menuItem['name'] ?? null,
                                'translation_key' => $menuItem['translation_key'] ?? null,
                                'icon' => $menuItem['icon'] ?? null,
                                'route' => $menuItem['route'] ?? null,
                                'permission' => $menuItem['permission'] ?? null,
                                'order' => $menuItem['order'] ?? 999,
                                'parent_id' => $menuItem['parent_id'] ?? null,
                                'children' => $menuItem['children'] ?? [],
                            ];
                        }
                    }
                } catch (\Exception $e) {
                    \Log::warning("Failed to read menu items from module '{$module->name}': " . $e->getMessage());
                }
            }
            
            return $menuItems;
        });
    }

    /**
     * Get dashboard widgets from enabled modules
     */
    public function getModuleDashboardWidgets(): array
    {
        return Cache::remember('module_dashboard_widgets', 3600, function () {
            $widgets = [];
            
            $enabledModules = ModuleRecord::enabled()->get();
            
            foreach ($enabledModules as $module) {
                if (!$module->path || !File::exists($module->path)) {
                    continue;
                }
                
                $moduleJsonPath = $module->path . '/module.json';
                
                if (!File::exists($moduleJsonPath)) {
                    continue;
                }
                
                try {
                    $moduleData = json_decode(File::get($moduleJsonPath), true);
                    
                    // Check if module has dashboard widgets defined
                    if (isset($moduleData['dashboard_widgets']) && is_array($moduleData['dashboard_widgets'])) {
                        foreach ($moduleData['dashboard_widgets'] as $widget) {
                            $widgets[] = [
                                'module' => $module->name,
                                'title' => $widget['title'] ?? null,
                                'view' => $widget['view'] ?? null,
                                'route' => $widget['route'] ?? null,
                                'permission' => $widget['permission'] ?? null,
                                'order' => $widget['order'] ?? 999,
                            ];
                        }
                    }
                } catch (\Exception $e) {
                    \Log::warning("Failed to read dashboard widgets from module '{$module->name}': " . $e->getMessage());
                }
            }
            
            return $widgets;
        });
    }

    /**
     * Clear module hooks cache
     */
    public function clearCache(): void
    {
        Cache::forget('module_menu_items');
        Cache::forget('module_dashboard_widgets');
    }
}

