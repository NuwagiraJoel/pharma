<?php

namespace Database\Seeders;

use App\Models\ModuleRecord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class ModuleSeeder extends Seeder
{
    /**
     * Seed core and add-on modules.
     */
    public function run(): void
    {
        $this->seedModule(
            'ecommerce',
            'Ecommerce',
            base_path('app/Modules/Ecommerce'),
            true
        );

        $this->seedModule(
            'multistore',
            'MultiStore',
            base_path('Modules/MultiStore'),
            false
        );
    }

    private function seedModule(string $alias, string $name, string $path, bool $enabled): void
    {
        if (!File::exists($path)) {
            return;
        }

        $moduleJsonPath = $path . '/module.json';
        $moduleData = [];
        if (File::exists($moduleJsonPath)) {
            $decoded = json_decode(File::get($moduleJsonPath), true);
            if (is_array($decoded)) {
                $moduleData = $decoded;
            }
        }

        ModuleRecord::updateOrCreate(
            ['alias' => $alias],
            [
                'name' => $moduleData['name'] ?? $name,
                'version' => $moduleData['version'] ?? '1.0.0',
                'description' => $moduleData['description'] ?? null,
                'author' => $moduleData['author'] ?? 'PMS Team',
                'is_enabled' => $enabled,
                'path' => $path,
                'metadata' => $moduleData,
            ]
        );
    }
}
