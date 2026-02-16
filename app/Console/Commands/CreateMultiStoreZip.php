<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use ZipArchive;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;

class CreateMultiStoreZip extends Command
{
    protected $signature = 'module:create-multistore-zip';
    protected $description = 'Create MultiStore-Addon.zip with correct structure';

    public function handle()
    {
        $this->info('=== MultiStore Module ZIP Creator ===');
        $this->newLine();

        $basePath = base_path();
        $moduleSourcePath = $basePath . DIRECTORY_SEPARATOR . 'Modules' . DIRECTORY_SEPARATOR . 'MultiStore_temp';
        $moduleTargetPath = $basePath . DIRECTORY_SEPARATOR . 'Modules' . DIRECTORY_SEPARATOR . 'MultiStore';
        $zipPath = $basePath . DIRECTORY_SEPARATOR . 'MultiStore-Addon.zip';

        // Step 1: Determine which directory to use
        $modulePath = null;
        if (is_dir($moduleTargetPath)) {
            $this->info('1. Using existing MultiStore directory');
            $modulePath = $moduleTargetPath;
        } elseif (is_dir($moduleSourcePath)) {
            $this->info('1. Using MultiStore_temp directory (will create ZIP from it)');
            $modulePath = $moduleSourcePath;
        } else {
            $this->error('ERROR: Neither Modules/MultiStore nor Modules/MultiStore_temp exists!');
            return 1;
        }
        $this->newLine();

        // Step 2: Verify module.json exists
        $moduleJsonPath = $modulePath . DIRECTORY_SEPARATOR . 'module.json';
        if (!file_exists($moduleJsonPath)) {
            $this->error("ERROR: module.json not found at: $moduleJsonPath");
            return 1;
        }
        $this->info('2. Verified module.json exists');
        $this->newLine();

        // Step 3: Remove old ZIP
        if (file_exists($zipPath)) {
            $this->info('3. Removing old ZIP file...');
            unlink($zipPath);
            $this->info('   ✓ Done');
        } else {
            $this->info('3. No old ZIP file to remove');
        }
        $this->newLine();

        // Step 4: Check ZipArchive
        if (!class_exists('ZipArchive')) {
            $this->error('ERROR: ZipArchive class not available. Please enable php_zip extension in php.ini');
            return 1;
        }
        $this->info('4. ZipArchive class available');
        $this->newLine();

        // Step 5: Create ZIP
        $this->info('5. Creating ZIP file...');
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            $this->error("ERROR: Failed to create ZIP file at: $zipPath");
            return 1;
        }

        $fileCount = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($modulePath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $filePath = $file->getRealPath();
                // Create path: MultiStore/path/to/file (with forward slashes)
                $relativePath = str_replace($modulePath . DIRECTORY_SEPARATOR, '', $filePath);
                $zipPathEntry = 'MultiStore/' . str_replace('\\', '/', $relativePath);
                
                $zip->addFile($filePath, $zipPathEntry);
                $fileCount++;
            }
        }

        $zip->close();
        $this->info("   ✓ Added $fileCount files");
        $this->newLine();

        // Step 6: Verify ZIP structure
        $this->info('6. Verifying ZIP structure...');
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
                $this->info("   ✓ module.json found at: $moduleJsonPathInZip");
                
                if ($moduleJsonPathInZip === 'MultiStore/module.json') {
                    $this->newLine();
                    $this->info('✅ SUCCESS! ZIP structure is CORRECT!');
                    $this->info('   The ZIP is ready for installation via Add-on Management panel.');
                } else {
                    $this->newLine();
                    $this->warn("⚠️  WARNING: module.json found but at unexpected path: $moduleJsonPathInZip");
                    $this->warn('   Expected: MultiStore/module.json');
                }
            } else {
                $this->error('   ❌ ERROR: module.json NOT found in ZIP!');
            }
            
            $zip->close();
        } else {
            $this->error('   ❌ ERROR: Failed to open ZIP for verification');
        }

        $this->newLine();
        $this->info('=== Complete ===');
        $this->info("ZIP file location: $zipPath");
        $this->info("File size: " . number_format(filesize($zipPath) / 1024, 2) . " KB");

        return 0;
    }
}

