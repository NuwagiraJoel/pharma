<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use ZipArchive;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;

class CreateAddonZips extends Command
{
    protected $signature = 'module:create-addon-zips {module?}';
    protected $description = 'Create ZIP files for MultiStore and Ecommerce add-ons';

    public function handle()
    {
        $module = $this->argument('module');
        
        if ($module && !in_array(strtolower($module), ['multistore', 'ecommerce', 'all'])) {
            $this->error("Invalid module. Use: multistore, ecommerce, or all");
            return 1;
        }

        $modulesToProcess = [];
        
        if (!$module || strtolower($module) === 'all') {
            $modulesToProcess = ['MultiStore', 'Ecommerce'];
        } else {
            $modulesToProcess = [ucfirst(strtolower($module))];
        }

        foreach ($modulesToProcess as $moduleName) {
            $this->newLine();
            $this->info("=== Creating {$moduleName} Add-on ZIP ===");
            $this->newLine();
            
            $result = $this->createModuleZip($moduleName);
            
            if ($result !== 0) {
                $this->error("Failed to create {$moduleName} ZIP");
                return $result;
            }
        }

        $this->newLine();
        $this->info('✅ All ZIP files created successfully!');
        $this->info('   You can now upload them via Add-on Management panel.');
        
        return 0;
    }

    protected function createModuleZip($moduleName)
    {
        $basePath = base_path();
        $modulePath = $basePath . DIRECTORY_SEPARATOR . 'Modules' . DIRECTORY_SEPARATOR . $moduleName;
        $zipFileName = $moduleName . '-Addon.zip';
        $zipPath = $basePath . DIRECTORY_SEPARATOR . $zipFileName;

        // Step 1: Check if module exists
        if (!is_dir($modulePath)) {
            $this->error("ERROR: Module directory not found: {$modulePath}");
            return 1;
        }
        $this->info("1. ✓ Module directory found: {$moduleName}");

        // Step 2: Verify module.json exists
        $moduleJsonPath = $modulePath . DIRECTORY_SEPARATOR . 'module.json';
        if (!file_exists($moduleJsonPath)) {
            $this->error("ERROR: module.json not found at: {$moduleJsonPath}");
            return 1;
        }
        $this->info("2. ✓ module.json verified");

        // Step 3: Remove old ZIP
        if (file_exists($zipPath)) {
            $this->info("3. Removing old ZIP file...");
            unlink($zipPath);
            $this->info("   ✓ Done");
        } else {
            $this->info("3. No old ZIP file to remove");
        }

        // Step 4: Check ZipArchive
        if (!class_exists('ZipArchive')) {
            $this->error('ERROR: ZipArchive class not available. Please enable php_zip extension in php.ini');
            return 1;
        }
        $this->info("4. ✓ ZipArchive available");

        // Step 5: Create ZIP
        $this->info("5. Creating ZIP file...");
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            $this->error("ERROR: Failed to create ZIP file at: {$zipPath}");
            return 1;
        }

        $fileCount = 0;
        $excludedDirs = ['.git', 'node_modules', '.idea', 'vendor'];
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($modulePath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $filePath = $file->getRealPath();
                $relativePath = str_replace($modulePath . DIRECTORY_SEPARATOR, '', $filePath);
                
                // Skip excluded directories
                $shouldExclude = false;
                foreach ($excludedDirs as $excludedDir) {
                    if (strpos($relativePath, $excludedDir) !== false) {
                        $shouldExclude = true;
                        break;
                    }
                }
                
                if ($shouldExclude) {
                    continue;
                }
                
                // Create path: ModuleName/path/to/file (with forward slashes)
                $zipPathEntry = $moduleName . '/' . str_replace('\\', '/', $relativePath);
                
                $zip->addFile($filePath, $zipPathEntry);
                $fileCount++;
            }
        }

        $zip->close();
        $this->info("   ✓ Added {$fileCount} files");

        // Step 6: Verify ZIP structure
        $this->info("6. Verifying ZIP structure...");
        $zip = new ZipArchive();
        if ($zip->open($zipPath) === TRUE) {
            $moduleJsonFound = false;
            $moduleJsonPathInZip = null;
            
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (strpos($name, 'module.json') !== false) {
                    $moduleJsonFound = true;
                    $moduleJsonPathInZip = $name;
                    break;
                }
            }
            
            if ($moduleJsonFound) {
                $expectedPath = "{$moduleName}/module.json";
                $this->info("   ✓ module.json found at: {$moduleJsonPathInZip}");
                
                if ($moduleJsonPathInZip === $expectedPath) {
                    $this->newLine();
                    $this->info("✅ SUCCESS! {$moduleName} ZIP structure is CORRECT!");
                    $this->info("   The ZIP is ready for installation via Add-on Management panel.");
                } else {
                    $this->newLine();
                    $this->warn("⚠️  WARNING: module.json found but at unexpected path: {$moduleJsonPathInZip}");
                    $this->warn("   Expected: {$expectedPath}");
                }
            } else {
                $this->error("   ❌ ERROR: module.json NOT found in ZIP!");
            }
            
            $zip->close();
        } else {
            $this->error("   ❌ ERROR: Failed to open ZIP for verification");
        }

        $this->newLine();
        $this->info("=== {$moduleName} Complete ===");
        $this->info("ZIP file location: {$zipPath}");
        $this->info("File size: " . number_format(filesize($zipPath) / 1024, 2) . " KB");

        return 0;
    }
}

