<?php

namespace App\Services;

use App\Models\Menu;
use App\Support\MultiStoreHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class MenuService
{
    protected ModuleHookService $moduleHookService;

    public function __construct(ModuleHookService $moduleHookService)
    {
        $this->moduleHookService = $moduleHookService;
    }

    /**
     * Get all menus for the current user (filtered by permissions)
     * Includes both database menus and module menu items
     */
    public function getMenusForUser()
    {
        // Include store context in cache key to ensure menus update when switching stores
        $storeId = session('current_store_id') ?? 'none';
        $storeContext = session('store_context') ?? 'none';
        $cacheKey = 'menus_user_' . Auth::id() . '_store_' . $storeId . '_context_' . $storeContext;

        return Cache::remember($cacheKey, 3600, function () {
            $menus = Menu::roots()
                ->active()
                ->ordered()
                ->with(['activeChildren' => function ($query) {
                    $query->ordered();
                }])
                ->get();

            // Filter menus by permissions
            $user = Auth::user();
            if (!$user) {
                return collect();
            }

            // Check if we're in store context and if it's the default store
            $isStoreContext = session('store_context') === 'store' && session('current_store_id');
            $isDefaultStore = false;
            
            if ($isStoreContext && MultiStoreHelper::available() && \Illuminate\Support\Facades\Schema::hasTable('stores')) {
                try {
                    $currentStore = \Modules\MultiStore\Models\Store::find(session('current_store_id'));
                    $isDefaultStore = $currentStore && $currentStore->is_default;
                } catch (\Exception $e) {
                    // If stores table doesn't exist or error, treat as not in store context
                    $isDefaultStore = false;
                }
            }

            $filteredMenus = $menus->filter(function ($menu) use ($user, $isStoreContext, $isDefaultStore) {
                if ($menu->permission && !Gate::forUser($user)->allows($menu->permission)) {
                    return false;
                }

                // Centralized Settings Logic: 
                // - Main Store (Default Store) should show ALL menus including Settings with ALL submenus
                // - Other stores should NOT show Settings menu
                if ($menu->route === 'admin.settings.index' || $menu->name === 'Settings') {
                    // Hide Settings menu only for non-default stores
                    if ($isStoreContext && !$isDefaultStore) {
                        return false;
                    }
                    // Show Settings menu for: Main Store (default), or when not in store context (main PMS)
                }

                // User Management Logic:
                // - Main Store (Default Store) should show User Management
                // - Other stores should NOT show User Management (only Super Admin can manage users)
                if ($menu->route === 'admin.users.index' || $menu->name === 'Users' || $menu->name === 'User Management') {
                    // Hide User Management menu for non-default stores
                    if ($isStoreContext && !$isDefaultStore) {
                        return false;
                    }
                    // Show User Management menu for: Main Store (default), or when not in store context (main PMS)
                }

                // Filter children by permissions and store context
                // Set both 'children' and 'activeChildren' relations for compatibility
                $filteredChildren = $menu->activeChildren->filter(function ($child) use ($user, $isStoreContext, $isDefaultStore, $menu) {
                    if ($child->permission && !Gate::forUser($user)->allows($child->permission)) {
                        return false;
                    }
                    
                    // For Settings menu children: Show ALL submenus for Main Store (Default Store)
                    // Hide only Add-on Management for non-default stores
                    if ($menu->route === 'admin.settings.index' || $menu->name === 'Settings') {
                        // Main Store (Default Store) shows ALL Settings submenus
                        if ($isStoreContext && $isDefaultStore) {
                            return true; // Show all Settings submenus for Main Store
                        }
                        // Non-default stores don't see Settings menu at all (already filtered above)
                        // But if somehow we get here, show all submenus
                        return true;
                    }
                    
                    // Hide Add-on Management for non-default stores (from other menus)
                    if ($isStoreContext && !$isDefaultStore && ($child->route === 'admin.modules.index' || $child->name === 'Add-on Management')) {
                        return false;
                    }
                    
                    return true;
                });
                
                // Set both relations for compatibility (sidebar uses activeChildren)
                $menu->setRelation('children', $filteredChildren);
                $menu->setRelation('activeChildren', $filteredChildren);

                return true;
            });

            // Merge module menu items (exclude Multi-Store from main PMS dashboard)
            $moduleMenuItems = $this->moduleHookService->getModuleMenuItems();
            
            // Filter out Multi-Store menus from main PMS dashboard
            // Multi-Store menus should only appear in Superadmin Control Hub
            $moduleMenuItems = collect($moduleMenuItems)->filter(function ($item) {
                $moduleName = strtolower($item['module'] ?? '');
                return $moduleName !== 'multi-store' 
                    && $moduleName !== 'multistore';
            })->values()->all();
            
            // Convert module menu items to Menu-like objects for compatibility
            $moduleMenus = collect($moduleMenuItems)->map(function ($item) use ($user) {
                // Check permission
                if ($item['permission'] && !Gate::forUser($user)->allows($item['permission'])) {
                    return null;
                }

                // Create a Menu-like object
                $menu = new Menu([
                    'name' => $item['name'],
                    'translation_key' => $item['translation_key'],
                    'icon' => $item['icon'],
                    'route' => $item['route'],
                    'permission' => $item['permission'],
                    'order' => $item['order'],
                    'is_active' => true,
                ]);
                $menu->id = 'module_' . md5($item['name'] . $item['module']); // Fake ID for module menus
                $menu->exists = true;

                // Handle children
                if (!empty($item['children'])) {
                    $children = collect($item['children'])->map(function ($child) use ($user, $item) {
                        if ($child['permission'] && !Gate::forUser($user)->allows($child['permission'])) {
                            return null;
                        }
                        $childMenu = new Menu([
                            'name' => $child['name'],
                            'translation_key' => $child['translation_key'],
                            'icon' => $child['icon'],
                            'route' => $child['route'],
                            'permission' => $child['permission'],
                            'order' => $child['order'],
                            'is_active' => true,
                        ]);
                        $childMenu->id = 'module_child_' . md5($child['name'] . $item['module']);
                        $childMenu->exists = true;
                        return $childMenu;
                    })->filter();
                    $menu->setRelation('activeChildren', $children);
                } else {
                    $menu->setRelation('activeChildren', collect());
                }

                return $menu;
            })->filter()->sortBy('order');

            // Merge and sort all menus
            return $filteredMenus->merge($moduleMenus)->sortBy('order');
        });
    }

    /**
     * Clear menu cache for user
     */
    public function clearCache($userId = null)
    {
        if ($userId) {
            Cache::forget('menus_user_' . $userId);
        } else {
            // Clear all user menu caches (simplified - in production, use tags)
            Cache::flush();
        }
    }

    /**
     * Get all menus (admin view - no permission filtering)
     */
    public function getAllMenus()
    {
        return Menu::roots()
            ->with(['children' => function ($query) {
                $query->ordered();
            }])
            ->ordered()
            ->get();
    }
}
