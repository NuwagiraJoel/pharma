<?php

namespace App\Services;

use App\Models\ModuleRecord;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use ZipArchive;
use Exception;

class ModuleManagerService
{
    protected string $modulesPath;
    protected string $legacyModulesPath;
    protected int $maxFileSize = 262144000; // 250MB in bytes

    public function __construct()
    {
        // Prefer app/Modules as module source; support legacy Modules/ for add-ons like MultiStore.
        $this->modulesPath = base_path('app/Modules');
        $this->legacyModulesPath = base_path('Modules');
        
        // Ensure Modules directory exists
        if (!File::exists($this->modulesPath)) {
            File::makeDirectory($this->modulesPath, 0755, true);
        }
    }

    /**
     * Validate and store uploaded ZIP file
     */
    public function validateAndStoreZip(UploadedFile $file): array
    {
        // Validate MIME type
        $allowedMimes = ['application/zip', 'application/x-zip-compressed', 'application/x-zip'];
        if (!in_array($file->getMimeType(), $allowedMimes)) {
            throw new Exception('Invalid file type. Only ZIP files are allowed.');
        }

        // Validate file size
        if ($file->getSize() > $this->maxFileSize) {
            throw new Exception('File size exceeds maximum allowed size of 250MB.');
        }

        // Sanitize filename to prevent directory traversal
        $originalName = $file->getClientOriginalName();
        $sanitizedName = $this->sanitizeFilename($originalName);
        
        // Store in temporary location
        $tempPath = storage_path('app/temp/modules');
        if (!File::exists($tempPath)) {
            File::makeDirectory($tempPath, 0755, true);
        }

        // Store the file using Laravel's storage
        $storedPath = $file->storeAs('temp/modules', $sanitizedName);
        
        // Get the absolute path using Storage facade (handles path normalization correctly)
        $fullPath = Storage::path($storedPath);
        
        // Verify file was actually saved
        if (!file_exists($fullPath)) {
            throw new Exception("Failed to save uploaded file. Expected at: {$fullPath}. Please check storage permissions and ensure the temp/modules directory exists.");
        }
        
        return [
            'path' => $fullPath,
            'filename' => $sanitizedName,
        ];
    }

    /**
     * Sanitize filename to prevent directory traversal attacks
     */
    protected function sanitizeFilename(string $filename): string
    {
        // Remove path components
        $filename = basename($filename);
        
        // Remove any non-alphanumeric characters except dots, hyphens, and underscores
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        
        // Ensure it ends with .zip
        if (!str_ends_with(strtolower($filename), '.zip')) {
            $filename .= '.zip';
        }
        
        return $filename;
    }

    /**
     * Extract ZIP file to Modules directory
     */
    public function extractZip(string $zipPath, ?string $moduleName = null): string
    {
        if (!class_exists('ZipArchive')) {
            throw new Exception('PHP ZipArchive extension is not available. Please enable the zip extension in php.ini');
        }

        // Verify file exists and is readable
        if (!file_exists($zipPath)) {
            throw new Exception("ZIP file does not exist at: {$zipPath}");
        }
        
        if (!is_readable($zipPath)) {
            throw new Exception("ZIP file is not readable: {$zipPath}");
        }
        
        $zip = new ZipArchive;
        $result = $zip->open($zipPath);
        
        if ($result !== true) {
            $errorMessage = match($result) {
                ZipArchive::ER_OK => 'No error',
                ZipArchive::ER_MULTIDISK => 'Multi-disk zip archives not supported',
                ZipArchive::ER_RENAME => 'Renaming temporary file failed',
                ZipArchive::ER_CLOSE => 'Closing zip archive failed',
                ZipArchive::ER_SEEK => 'Seek error',
                ZipArchive::ER_READ => 'Read error',
                ZipArchive::ER_WRITE => 'Write error',
                ZipArchive::ER_CRC => 'CRC error',
                ZipArchive::ER_ZIPCLOSED => 'Containing zip archive was closed',
                ZipArchive::ER_NOENT => 'No such file',
                ZipArchive::ER_EXISTS => 'File already exists',
                ZipArchive::ER_OPEN => "Can't open file: {$zipPath}",
                ZipArchive::ER_TMPOPEN => 'Failure to create temporary file',
                ZipArchive::ER_ZLIB => 'Zlib error',
                ZipArchive::ER_MEMORY => 'Memory allocation failure',
                ZipArchive::ER_CHANGED => 'Entry has been changed',
                ZipArchive::ER_COMPNOTSUPP => 'Compression method not supported',
                ZipArchive::ER_EOF => 'Premature EOF',
                ZipArchive::ER_INVAL => 'Invalid argument',
                ZipArchive::ER_NOZIP => 'Not a zip archive',
                ZipArchive::ER_INTERNAL => 'Internal error',
                ZipArchive::ER_INCONS => 'Zip archive inconsistent',
                ZipArchive::ER_REMOVE => "Can't remove file: {$zipPath}",
                ZipArchive::ER_DELETED => 'Entry has been deleted',
                default => "Unknown error (code: {$result})"
            };
            throw new Exception("Failed to open ZIP file: {$errorMessage}");
        }

        try {
            // If module name not provided, try to detect from ZIP structure
            if (!$moduleName) {
                $moduleName = $this->detectModuleName($zip);
            }

            $modulesBasePath = $this->resolveModulesBasePath($zip);
            if (!File::exists($modulesBasePath)) {
                File::makeDirectory($modulesBasePath, 0755, true);
            }
            $extractPath = $modulesBasePath . '/' . $moduleName;

            // If module directory already exists, delete it first (for upgrades/reinstalls)
            if (File::exists($extractPath)) {
                Log::info("Module directory '{$moduleName}' already exists. Removing for reinstall/upgrade.");
                File::deleteDirectory($extractPath);
            }

            // Check if ZIP has a root directory that matches the module name
            // If so, we need to extract and then move files up one level
            $hasRootDirectory = false;
            $rootDirectory = null;
            
            // First, check if module.json is nested under a root directory
            Log::info("Checking ZIP structure for nested directories. Total files: {$zip->numFiles}");
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $filename = $zip->getNameIndex($i);
                // Normalize path separators
                $filename = str_replace('\\', '/', $filename);
                
                if (basename($filename) === 'module.json') {
                    $parts = array_filter(explode('/', $filename)); // Filter out empty parts
                    Log::info("Found module.json at: {$filename}, parts: " . json_encode($parts));
                    if (count($parts) > 1) {
                        // module.json is nested, get the root directory
                        $rootDirectory = reset($parts); // First non-empty part
                        $hasRootDirectory = true;
                        Log::info("Detected nested module.json under root directory: {$rootDirectory} (full path: {$filename})");
                        break;
                    } else {
                        // module.json is at root level
                        Log::info("Found module.json at root level: {$filename}");
                    }
                }
            }
            
            // If not found via module.json, check directory structure
            if (!$hasRootDirectory) {
                // Check first entry - if it's a directory, that's likely the root
                if ($zip->numFiles > 0) {
                    $firstEntry = $zip->getNameIndex(0);
                    $parts = array_filter(explode('/', $firstEntry));
                    if (count($parts) > 0) {
                        $potentialRoot = reset($parts);
                        // Check if all entries start with this root
                        $allMatch = true;
                        $checked = 0;
                        for ($i = 0; $i < min(10, $zip->numFiles); $i++) {
                            $filename = $zip->getNameIndex($i);
                            $entryParts = array_filter(explode('/', $filename));
                            if (count($entryParts) > 0 && reset($entryParts) !== $potentialRoot) {
                                $allMatch = false;
                                break;
                            }
                            $checked++;
                        }
                        if ($allMatch && $checked > 0) {
                            $rootDirectory = $potentialRoot;
                            $hasRootDirectory = true;
                            Log::info("Detected root directory from structure: {$rootDirectory}");
                        }
                    }
                }
            }

            // Extract ZIP to a temporary location first
            $tempExtractPath = $extractPath . '_temp';
            if (File::exists($tempExtractPath)) {
                File::deleteDirectory($tempExtractPath);
            }

            // Extract ZIP
            if (!$zip->extractTo($tempExtractPath)) {
                throw new Exception('Failed to extract ZIP file.');
            }

            // Close ZIP before file operations (we don't need it anymore)
            $zip->close();
            $zip = null; // Mark as closed to prevent double-close

            // If ZIP has a root directory matching module name, move contents up one level
            Log::info("hasRootDirectory: " . ($hasRootDirectory ? 'true' : 'false') . ", rootDirectory: " . ($rootDirectory ?? 'null'));
            
            if ($hasRootDirectory && $rootDirectory) {
                $rootPath = $tempExtractPath . DIRECTORY_SEPARATOR . $rootDirectory;
                Log::info("Checking for nested root directory at: {$rootPath}");
                Log::info("Temp extract path exists: " . (File::exists($tempExtractPath) ? 'yes' : 'no'));
                Log::info("Root path exists: " . (File::exists($rootPath) ? 'yes' : 'no'));
                
                if (File::exists($rootPath)) {
                    Log::info("Copying nested root directory: {$rootPath} to {$extractPath}");
                    
                    // Ensure target does not exist before copy
                    if (File::exists($extractPath)) {
                        File::deleteDirectory($extractPath);
                    }
                    
                    $copied = File::copyDirectory($rootPath, $extractPath);
                    
                    if (!$copied) {
                        throw new Exception("Failed to copy module contents from '{$rootPath}' to '{$extractPath}'.");
                    }
                    
                    // Verify module.json was moved
                    $movedModuleJson = $extractPath . DIRECTORY_SEPARATOR . 'module.json';
                    if (File::exists($movedModuleJson)) {
                        Log::info("module.json successfully moved to: {$movedModuleJson}");
                    } else {
                        Log::error("module.json NOT found after moving at: {$movedModuleJson}");
                        // List what was actually moved
                        $movedItems = scandir($extractPath);
                        Log::error("Items in extract path after move:");
                        foreach ($movedItems as $movedItem) {
                            if ($movedItem !== '.' && $movedItem !== '..') {
                                Log::error("  - {$movedItem}");
                            }
                        }
                    }
                    
                    // Clean up temp directory
                    File::deleteDirectory($tempExtractPath);
                    
                    Log::info("Successfully moved contents from nested root directory");
                } else {
                    Log::warning("Root directory not found at: {$rootPath}");
                    // List what's actually in temp extract path
                    if (File::exists($tempExtractPath)) {
                        $tempItems = scandir($tempExtractPath);
                        Log::warning("Contents of temp extract path:");
                        foreach ($tempItems as $item) {
                            if ($item !== '.' && $item !== '..') {
                                $itemPath = $tempExtractPath . DIRECTORY_SEPARATOR . $item;
                                $type = is_dir($itemPath) ? 'DIR' : 'FILE';
                                Log::warning("  [{$type}] {$item}");
                            }
                        }
                    }
                    
                    // Root directory not found, maybe files are already at temp level?
                    // Check if module.json exists in temp path
                    $moduleJsonInTemp = $tempExtractPath . DIRECTORY_SEPARATOR . 'module.json';
                    if (File::exists($moduleJsonInTemp)) {
                        Log::info("module.json found at temp level, moving entire temp directory");
                        if (File::exists($extractPath)) {
                            File::deleteDirectory($extractPath);
                        }
                        File::moveDirectory($tempExtractPath, $extractPath);
                    } else {
                        // Try to find module.json in subdirectories
                        Log::warning("module.json not found in expected locations, searching subdirectories");
                        if (File::exists($tempExtractPath)) {
                            $tempItems = scandir($tempExtractPath);
                            foreach ($tempItems as $item) {
                                if ($item !== '.' && $item !== '..') {
                                    $itemPath = $tempExtractPath . DIRECTORY_SEPARATOR . $item;
                                    if (is_dir($itemPath)) {
                                        $moduleJsonInSubdir = $itemPath . DIRECTORY_SEPARATOR . 'module.json';
                                        if (File::exists($moduleJsonInSubdir)) {
                                            Log::info("Found module.json in subdirectory: {$itemPath}");
                                            // This is the root directory we're looking for
                                            $rootPath = $itemPath;
                                            // Move contents from this subdirectory
                                            File::makeDirectory($extractPath, 0755, true);
                                            $subItems = scandir($rootPath);
                                            foreach ($subItems as $subItem) {
                                                if ($subItem === '.' || $subItem === '..') {
                                                    continue;
                                                }
                                                $subSource = $rootPath . DIRECTORY_SEPARATOR . $subItem;
                                                $subTarget = $extractPath . DIRECTORY_SEPARATOR . $subItem;
                                                if (is_dir($subSource)) {
                                                    File::moveDirectory($subSource, $subTarget);
                                                } else {
                                                    File::move($subSource, $subTarget);
                                                }
                                            }
                                            File::deleteDirectory($tempExtractPath);
                                            break;
                                        }
                                    }
                                }
                            }
                        }
                        
                        // If we still haven't found it, throw error
                        if (!File::exists($extractPath . DIRECTORY_SEPARATOR . 'module.json')) {
                            throw new Exception("Could not find module.json after extraction. Root directory: {$rootDirectory}, Temp path: {$tempExtractPath}");
                        }
                    }
                }
            } else {
                // No root directory detected, just rename temp to final path
                Log::info("No nested root directory detected, moving temp directory to final path");
                if (File::exists($tempExtractPath)) {
                    if (File::exists($extractPath)) {
                        File::deleteDirectory($extractPath);
                    }
                    File::moveDirectory($tempExtractPath, $extractPath);
                }
            }
            
            // Verify module.json exists after extraction
            $moduleJsonPath = $extractPath . DIRECTORY_SEPARATOR . 'module.json';
            if (!File::exists($moduleJsonPath)) {
                Log::error("module.json not found at expected path: {$moduleJsonPath}");
                // List contents of extract path for debugging
                if (File::exists($extractPath)) {
                    $extractItems = scandir($extractPath);
                    Log::error("Contents of extract path:");
                    foreach ($extractItems as $item) {
                        if ($item !== '.' && $item !== '..') {
                            Log::error("  - {$item}");
                        }
                    }
                }
                throw new Exception("module.json not found in module '{$moduleName}' after extraction. Expected at: {$moduleJsonPath}");
            }

            return $extractPath;
        } catch (Exception $e) {
            // Only close zip if it's still open (might have been closed already at line 223)
            if (isset($zip) && $zip !== null) {
                try {
                    $zip->close();
                } catch (\ValueError $ve) {
                    // Zip already closed or invalid - this is expected if zip was closed earlier
                    // Ignore this error as it's not a problem
                } catch (\Exception $closeException) {
                    // Other errors - log but don't fail
                    Log::warning("Error closing ZIP file: " . $closeException->getMessage());
                }
            }
            throw $e;
        }
    }

    /**
     * Detect module name from ZIP structure
     */
    protected function detectModuleName(ZipArchive $zip): string
    {
        // Pass 1: Prefer module.json if present anywhere in the archive.
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);

            if (basename($filename) === 'module.json') {
                $content = $zip->getFromIndex($i);
                $data = json_decode($content, true);

                if (isset($data['name'])) {
                    return $this->sanitizeModuleName($data['name']);
                }
            }
        }

        // Pass 2: Fallback to the top-level directory name (if any).
        if ($zip->numFiles > 0) {
            $firstEntry = $zip->getNameIndex(0);
            if (str_ends_with($firstEntry, '/')) {
                $moduleName = trim($firstEntry, '/');
                return $this->sanitizeModuleName($moduleName);
            }
        }

        throw new Exception('Could not detect module name from ZIP structure. Please ensure module.json exists or ZIP has a root directory.');
    }

    /**
     * Sanitize module name
     */
    protected function sanitizeModuleName(string $name): string
    {
        // Convert to PascalCase and remove special characters
        $name = preg_replace('/[^a-zA-Z0-9]/', '', $name);
        return ucfirst($name);
    }

    /**
     * Install module (extract, enable, migrate, publish)
     */
    public function installModule(string $zipPath): ModuleRecord
    {
        // Normalize path separators for Windows compatibility
        $zipPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $zipPath);
        
        // Verify file exists before proceeding
        if (!file_exists($zipPath)) {
            throw new Exception("ZIP file not found at: {$zipPath}. Please ensure the file was uploaded successfully.");
        }
        
        try {
            // Extract ZIP
            $extractPath = $this->extractZip($zipPath);
            $moduleName = basename($extractPath);

            // Read module.json
            $moduleJsonPath = $extractPath . '/module.json';
            if (!File::exists($moduleJsonPath)) {
                throw new Exception("module.json not found in module '{$moduleName}'.");
            }

            $moduleData = json_decode(File::get($moduleJsonPath), true);
            
            if (!isset($moduleData['name'])) {
                throw new Exception("Module name not found in module.json.");
            }

            // Check if module already exists in database
            $module = ModuleRecord::where('name', $moduleData['name'])
                ->orWhere('alias', strtolower($moduleName))
                ->first();

            if ($module) {
                // Update existing module record (for upgrades/reinstalls)
                Log::info("Module '{$moduleData['name']}' already exists in database. Updating record.");
                $wasEnabled = $module->is_enabled;
                
                $module->update([
                    'alias' => strtolower($moduleName),
                    'version' => $moduleData['version'] ?? $module->version ?? '1.0.0',
                    'description' => $moduleData['description'] ?? $module->description,
                    'author' => $moduleData['author'] ?? $module->author,
                    'path' => $extractPath,
                    'metadata' => $moduleData,
                    'is_enabled' => false, // Will be re-enabled after migration
                ]);
                
                // Disable temporarily for re-migration
                if ($wasEnabled) {
                    $this->disableModule($module);
                }
            } else {
                // Create new module record
                $module = ModuleRecord::create([
                    'name' => $moduleData['name'],
                    'alias' => strtolower($moduleName),
                    'version' => $moduleData['version'] ?? '1.0.0',
                    'description' => $moduleData['description'] ?? null,
                    'author' => $moduleData['author'] ?? null,
                    'is_enabled' => false, // Will be enabled after migration
                    'path' => $extractPath,
                    'metadata' => $moduleData,
                ]);
            }

            // Enable module
            $this->enableModule($module);

            // Run migrations
            $this->runMigrations($module);

            // Run default store seeder (creates Main PMS store automatically)
            $this->runDefaultStoreSeeder($module);

            // Publish assets
            $this->publishAssets($module);

            // Register module permissions if defined in module.json
            $this->registerModulePermissions($module);

            return $module->fresh();
        } catch (Exception $e) {
            Log::error('Module installation failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Enable module
     */
    public function enableModule(ModuleRecord $module): void
    {
        try {
            // Simply update the database record - service providers check is_enabled in their boot() methods
            $module->update(['is_enabled' => true]);
            
            Log::info("Module '{$module->name}' enabled successfully.");
        } catch (Exception $e) {
            Log::error("Failed to enable module '{$module->name}': " . $e->getMessage());
            throw new Exception("Failed to enable module: " . $e->getMessage());
        }
    }

    /**
     * Disable module
     */
    public function disableModule(ModuleRecord $module): void
    {
        try {
            // Simply update the database record - service providers check is_enabled in their boot() methods
            $module->update(['is_enabled' => false]);
            
            Log::info("Module '{$module->name}' disabled successfully.");
        } catch (Exception $e) {
            Log::error("Failed to disable module '{$module->name}': " . $e->getMessage());
            throw new Exception("Failed to disable module: " . $e->getMessage());
        }
    }

    /**
     * Run module migrations
     */
    public function runMigrations(ModuleRecord $module): void
    {
        try {
            $migrationsPath = $module->path . DIRECTORY_SEPARATOR . 'Database' . DIRECTORY_SEPARATOR . 'Migrations';
            
            if (!File::exists($migrationsPath)) {
                Log::info("No migrations directory found for module '{$module->name}'. Skipping migrations.");
                return;
            }
            
            // Run migrations using standard Laravel migrate command with --path option
            // Convert absolute path to relative path from base_path
            $relativePath = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $migrationsPath);
            // Laravel expects forward slashes in paths
            $relativePath = str_replace('\\', '/', $relativePath);
            
            Artisan::call('migrate', ['--path' => $relativePath, '--force' => true]);
            
            Log::info("Migrations run for module '{$module->name}'.");
        } catch (Exception $e) {
            Log::warning("Migration failed for module '{$module->name}': " . $e->getMessage());
            // Don't throw - module might not have migrations or they might already be run
        }
    }

    /**
     * Run default store seeder for Multi-Store module
     */
    protected function runDefaultStoreSeeder(ModuleRecord $module): void
    {
        try {
            // Only run for Multi-Store module
            if (strtolower($module->alias) !== 'multistore' && strtolower($module->name) !== 'multi-store') {
                return;
            }

            $seederPath = $module->path . DIRECTORY_SEPARATOR . 'Database' . DIRECTORY_SEPARATOR . 'Seeders' . DIRECTORY_SEPARATOR . 'DefaultStoreSeeder.php';
            
            if (!File::exists($seederPath)) {
                Log::info("DefaultStoreSeeder not found for module '{$module->name}'. Skipping.");
                return;
            }

            // Run the seeder
            Artisan::call('db:seed', [
                '--class' => 'Modules\\MultiStore\\Database\\Seeders\\DefaultStoreSeeder',
                '--force' => true
            ]);
            
            Log::info("Default store seeder run for module '{$module->name}'. Main PMS store created automatically.");
        } catch (Exception $e) {
            Log::warning("Default store seeder failed for module '{$module->name}': " . $e->getMessage());
            // Don't throw - seeder might fail if stores already exist, which is fine
        }
    }

    /**
     * Publish module assets
     */
    protected function publishAssets(ModuleRecord $module): void
    {
        try {
            // Assets are typically served directly from the module's Resources directory
            // No special publishing needed for this module system
            Log::info("Assets check completed for module '{$module->name}'.");
        } catch (Exception $e) {
            Log::warning("Asset check failed for module '{$module->name}': " . $e->getMessage());
            // Don't throw - assets are optional
        }
    }

    /**
     * Delete module completely
     */
    public function deleteModule(ModuleRecord $module): void
    {
        try {
            // Disable first
            if ($module->is_enabled) {
                $this->disableModule($module);
            }

            // Rollback migrations before deleting files
            $this->rollbackMigrations($module);

            // Delete files
            if ($module->path && File::exists($module->path)) {
                File::deleteDirectory($module->path);
            }

            // Delete from database
            $module->delete();

            Log::info("Module '{$module->name}' deleted successfully.");
        } catch (Exception $e) {
            Log::error("Failed to delete module '{$module->name}': " . $e->getMessage());
            throw new Exception("Failed to delete module: " . $e->getMessage());
        }
    }

    /**
     * Rollback module migrations
     */
    protected function rollbackMigrations(ModuleRecord $module): void
    {
        try {
            $migrationsPath = $module->path . DIRECTORY_SEPARATOR . 'Database' . DIRECTORY_SEPARATOR . 'Migrations';
            
            if (!File::exists($migrationsPath)) {
                Log::info("No migrations directory found for module '{$module->name}'. Skipping rollback.");
                return;
            }
            
            // Convert absolute path to relative path from base_path
            $relativePath = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $migrationsPath);
            // Laravel expects forward slashes in paths
            $relativePath = str_replace('\\', '/', $relativePath);
            
            // Rollback migrations for this module only
            // We need to rollback in reverse order of migration timestamps
            Artisan::call('migrate:rollback', [
                '--path' => $relativePath,
                '--force' => true
            ]);
            
            Log::info("Migrations rolled back for module '{$module->name}'.");
        } catch (Exception $e) {
            Log::warning("Migration rollback failed for module '{$module->name}': " . $e->getMessage());
            // Don't throw - module deletion should continue even if rollback fails
            // The database tables will remain, but the module files will be deleted
        }
    }

    /**
     * Register module permissions from module.json
     */
    protected function registerModulePermissions(ModuleRecord $module): void
    {
        try {
            if (!$module->path || !File::exists($module->path . '/module.json')) {
                return;
            }

            $moduleData = json_decode(File::get($module->path . '/module.json'), true);
            
            if (isset($moduleData['permissions']) && is_array($moduleData['permissions'])) {
                $permissionService = app(\App\Services\PermissionService::class);
                $permissionService->registerModulePermissions(
                    $module->name,
                    $moduleData['permissions'],
                    $module->name
                );
                
                Log::info("Permissions registered for module '{$module->name}'.");
            }
        } catch (\Exception $e) {
            Log::warning("Failed to register permissions for module '{$module->name}': " . $e->getMessage());
        }
    }

    /**
     * Get all installed modules from Modules directory
     * Safe version that handles missing files gracefully
     */
    public function scanModulesDirectory(): array
    {
        $modules = [];
        
        $pathsToScan = [
            $this->modulesPath,
            $this->legacyModulesPath,
        ];

        $seen = [];

        foreach ($pathsToScan as $basePath) {
            if (!File::exists($basePath) || !is_dir($basePath)) {
                continue;
            }

            try {
                $directories = File::directories($basePath);
            } catch (\Exception $e) {
                Log::warning("Failed to scan modules directory: " . $e->getMessage());
                continue;
            }

            foreach ($directories as $dir) {
                if (!is_dir($dir)) {
                    continue;
                }

                $moduleName = basename($dir);
                $moduleJsonPath = $dir . '/module.json';

                if (!is_file($moduleJsonPath) || !is_readable($moduleJsonPath)) {
                    Log::warning("Module '{$moduleName}' missing or unreadable module.json - skipping");
                    continue;
                }

                try {
                    $moduleData = json_decode(File::get($moduleJsonPath), true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        Log::warning("Invalid JSON in module.json for '{$moduleName}': " . json_last_error_msg());
                        continue;
                    }

                    $aliasKey = strtolower($moduleData['alias'] ?? $moduleName);
                    if (isset($seen[$aliasKey])) {
                        continue;
                    }
                    $seen[$aliasKey] = true;

                    $modules[] = [
                        'name' => $moduleData['name'] ?? $moduleName,
                        'alias' => $aliasKey,
                        'path' => $dir,
                        'metadata' => $moduleData,
                    ];
                } catch (\Exception $e) {
                    Log::warning("Failed to read module.json for '{$moduleName}': " . $e->getMessage());
                    continue;
                }
            }
        }

        return $modules;
    }

    /**
     * Determine which base path to use based on module.json providers.
     */
    protected function resolveModulesBasePath(ZipArchive $zip): string
    {
        $moduleData = $this->readModuleJsonFromZip($zip);
        if (!$moduleData) {
            return $this->modulesPath;
        }

        $providers = $moduleData['Providers'] ?? [];
        if (is_array($providers)) {
            foreach ($providers as $provider) {
                if (is_string($provider) && str_starts_with($provider, 'Modules\\')) {
                    return $this->legacyModulesPath;
                }
            }
        }

        return $this->modulesPath;
    }

    /**
     * Read module.json content directly from a ZIP archive.
     */
    protected function readModuleJsonFromZip(ZipArchive $zip): ?array
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);
            if (basename($filename) !== 'module.json') {
                continue;
            }

            $content = $zip->getFromIndex($i);
            if ($content === false) {
                continue;
            }

            $data = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                continue;
            }

            return $data;
        }

        return null;
    }
}
