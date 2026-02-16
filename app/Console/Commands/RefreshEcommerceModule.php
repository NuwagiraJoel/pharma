<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ModuleRecord;
use App\Services\ModuleHookService;
use App\Services\MenuService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class RefreshEcommerceModule extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ecommerce:refresh';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Refresh Ecommerce module registration and clear menu cache';

    /**
     * Execute the console command.
     */
    public function handle(ModuleHookService $moduleHookService, MenuService $menuService): int
    {
        $this->info('Refreshing Ecommerce module...');

        $ecommercePath = base_path('app/Modules/Ecommerce');
        $moduleJsonPath = $ecommercePath . '/module.json';

        if (!File::exists($moduleJsonPath)) {
            $this->error("module.json not found at: {$moduleJsonPath}");
            return 1;
        }

        try {
            $moduleData = json_decode(File::get($moduleJsonPath), true);
            
            if (!$moduleData) {
                $this->error('Failed to parse module.json');
                return 1;
            }

            // Update or create module record
            $module = ModuleRecord::updateOrCreate(
                ['alias' => 'ecommerce'],
                [
                    'name' => $moduleData['name'] ?? 'Ecommerce',
                    'version' => $moduleData['version'] ?? '1.0.0',
                    'description' => $moduleData['description'] ?? 'Ecommerce module',
                    'author' => $moduleData['author'] ?? 'PMS Team',
                    'path' => $ecommercePath,
                    'metadata' => $moduleData,
                ]
            );

            // Ensure module is enabled
            if (!$module->is_enabled) {
                $module->update(['is_enabled' => true]);
                $this->info('Ecommerce module enabled.');
            }

            $this->info("Module '{$module->name}' refreshed successfully.");

            // Clear caches
            $moduleHookService->clearCache();
            $menuService->clearCache();
            $this->info('Menu cache cleared.');

            $this->info('Ecommerce module refresh completed!');
            return 0;
        } catch (\Exception $e) {
            $this->error('Error refreshing module: ' . $e->getMessage());
            Log::error('Failed to refresh Ecommerce module: ' . $e->getMessage());
            return 1;
        }
    }
}

