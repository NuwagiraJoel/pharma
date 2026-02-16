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

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ModuleRecord;
use App\Services\ModuleManagerService;
use App\Services\ModuleHookService;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ModuleController extends Controller
{
    protected ModuleManagerService $moduleManager;
    protected ModuleHookService $moduleHookService;
    protected MenuService $menuService;

    public function __construct(
        ModuleManagerService $moduleManager,
        ModuleHookService $moduleHookService,
        MenuService $menuService
    ) {
        $this->moduleManager = $moduleManager;
        $this->moduleHookService = $moduleHookService;
        $this->menuService = $menuService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Get only add-on modules (exclude core modules)
        // Core modules are part of the main PMS and should not appear in add-on management
        $modules = ModuleRecord::whereNotIn('alias', $this->getCoreModules())
            ->orderBy('name')
            ->get();
        
        return view('admin.modules.index', compact('modules'));
    }

    /**
     * Store a newly created resource in storage (upload and install module).
     */
    public function store(Request $request)
    {
        $request->validate([
            'module_zip' => 'required|file|mimes:zip|max:256000', // 250MB max (in kilobytes)
        ]);

        try {
            // Validate and store ZIP
            $zipData = $this->moduleManager->validateAndStoreZip($request->file('module_zip'));
            
            // Install module
            $module = $this->moduleManager->installModule($zipData['path']);
            
            // Clean up temporary file
            if (file_exists($zipData['path'])) {
                unlink($zipData['path']);
            }

            // Clear caches
            $this->moduleHookService->clearCache();
            $this->menuService->clearCache();

            // Check if this is Multi-Store module installation
            $moduleAlias = strtolower((string) $module->alias);
            $moduleName = strtolower((string) $module->name);
            $metadata = is_array($module->metadata) ? $module->metadata : [];
            $metaAlias = strtolower((string) ($metadata['alias'] ?? ''));
            $metaName = strtolower((string) ($metadata['name'] ?? ''));
            $providers = $metadata['Providers'] ?? $metadata['providers'] ?? [];
            $hasMultiStoreProvider = false;
            if (is_array($providers)) {
                foreach ($providers as $provider) {
                    if (is_string($provider) && str_contains(strtolower($provider), 'multistore')) {
                        $hasMultiStoreProvider = true;
                        break;
                    }
                }
            }
            $path = strtolower((string) $module->path);

            $isMultiStore = $moduleAlias === 'multistore'
                || $moduleName === 'multi-store'
                || $moduleName === 'multistore'
                || $metaAlias === 'multistore'
                || $metaName === 'multi-store'
                || $metaName === 'multistore'
                || $hasMultiStoreProvider
                || str_contains($path, DIRECTORY_SEPARATOR . 'multistore')
                || str_contains($path, '/multistore');

            if ($isMultiStore) {
                $loginUrl = url('/superadmin/login');
                $password = env('MULTISTORE_SUPERADMIN_PASSWORD', 'Superadmin_ayaantec');
                
                return redirect()
                    ->route('admin.modules.index')
                    ->with('multistore_installed', true)
                    ->with('multistore_login_url', $loginUrl)
                    ->with('multistore_password', $password)
                    ->with('success', "Module '{$module->name}' installed successfully!");
            }

            return redirect()
                ->route('admin.modules.index')
                ->with('success', "Module '{$module->name}' installed successfully!");
        } catch (\Exception $e) {
            Log::error('Module upload failed: ' . $e->getMessage());
            
            // Clean up on error
            if (isset($zipData['path']) && file_exists($zipData['path'])) {
                unlink($zipData['path']);
            }

            return redirect()
                ->route('admin.modules.index')
                ->with('error', 'Failed to install module: ' . $e->getMessage());
        }
    }

    /**
     * Get list of core modules that cannot be modified
     */
    protected function getCoreModules(): array
    {
        return [
            'ecommerce',
            'pos',
            'productmanagement',
            'purchase',
            'prescription',
            'reports',
            'settings',
            'language',
            'usermanagement',
            'licensing',
        ];
    }

    /**
     * Toggle module status (enable/disable).
     */
    public function toggleStatus(ModuleRecord $module)
    {
        // Prevent modification of core modules
        if (in_array(strtolower($module->alias), $this->getCoreModules())) {
            return redirect()
                ->route('admin.modules.index')
                ->with('error', "Cannot modify core module '{$module->name}'. Core modules are part of the main system.");
        }

        try {
            if ($module->is_enabled) {
                $this->moduleManager->disableModule($module);
                $message = "Module '{$module->name}' disabled successfully.";
            } else {
                $this->moduleManager->enableModule($module);
                $this->moduleManager->runMigrations($module);
                $message = "Module '{$module->name}' enabled successfully.";
            }

            // Clear caches
            $this->moduleHookService->clearCache();
            $this->menuService->clearCache();

            return redirect()
                ->route('admin.modules.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Module status toggle failed: ' . $e->getMessage());
            
            return redirect()
                ->route('admin.modules.index')
                ->with('error', 'Failed to toggle module status: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ModuleRecord $module)
    {
        // Prevent deletion of core modules
        if (in_array(strtolower($module->alias), $this->getCoreModules())) {
            return redirect()
                ->route('admin.modules.index')
                ->with('error', "Cannot delete core module '{$module->name}'. Core modules are part of the main system.");
        }

        try {
            $moduleName = $module->name;
            $this->moduleManager->deleteModule($module);

            // Clear caches
            $this->moduleHookService->clearCache();
            $this->menuService->clearCache();

            return redirect()
                ->route('admin.modules.index')
                ->with('success', "Module '{$moduleName}' deleted successfully!");
        } catch (\Exception $e) {
            Log::error('Module deletion failed: ' . $e->getMessage());
            
            return redirect()
                ->route('admin.modules.index')
                ->with('error', 'Failed to delete module: ' . $e->getMessage());
        }
    }
}
