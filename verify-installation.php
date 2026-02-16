<?php
/**
 * Installation Verification Script
 * Run this after extracting the ZIP to verify all files are present
 * 
 * Usage: php verify-installation.php
 */

echo "=== Pharmacy Management Software - Installation Verification ===\n\n";

$basePath = __DIR__;
$errors = [];
$warnings = [];

// Check required directories
$requiredDirs = [
    'app',
    'bootstrap',
    'config',
    'database',
    'public',
    'resources',
    'routes',
    'storage',
    'vendor',
];

echo "1. Checking required directories...\n";
foreach ($requiredDirs as $dir) {
    $path = $basePath . DIRECTORY_SEPARATOR . $dir;
    if (!is_dir($path)) {
        $errors[] = "Missing directory: {$dir}";
        echo "   ❌ {$dir} - NOT FOUND\n";
    } else {
        echo "   ✅ {$dir} - Found\n";
    }
}

// Check vendor directory completeness
echo "\n2. Checking vendor directory...\n";
$vendorPath = $basePath . DIRECTORY_SEPARATOR . 'vendor';
if (is_dir($vendorPath)) {
    $vendorDirs = glob($vendorPath . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR);
    $vendorCount = count($vendorDirs);
    echo "   ✅ Vendor directory found ({$vendorCount} packages)\n";
    
    // Check critical packages
    $criticalPackages = [
        'nwidart/laravel-modules',
        'laravel/framework',
        'spatie/laravel-permission',
    ];
    
    // Note: illuminate/support is part of laravel/framework, not a separate package
    
    foreach ($criticalPackages as $package) {
        $packagePath = $vendorPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $package);
        if (is_dir($packagePath)) {
            echo "   ✅ {$package} - Found\n";
        } else {
            $errors[] = "Missing package: {$package}";
            echo "   ❌ {$package} - NOT FOUND\n";
        }
    }
} else {
    $errors[] = "Vendor directory not found";
    echo "   ❌ Vendor directory - NOT FOUND\n";
}

// Check critical files
echo "\n3. Checking critical files...\n";
$criticalFiles = [
    'artisan',
    'composer.json',
    '.env.example',
    'public/index.php',
    'public/.htaccess',
    'index.php',
    '.htaccess',
];

foreach ($criticalFiles as $file) {
    $path = $basePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file);
    if (file_exists($path)) {
        echo "   ✅ {$file} - Found\n";
    } else {
        $warnings[] = "Missing file: {$file}";
        echo "   ⚠️  {$file} - NOT FOUND\n";
    }
}

// Check storage permissions
echo "\n4. Checking storage permissions...\n";
$storagePath = $basePath . DIRECTORY_SEPARATOR . 'storage';
if (is_dir($storagePath)) {
    if (is_writable($storagePath)) {
        echo "   ✅ Storage directory is writable\n";
    } else {
        $warnings[] = "Storage directory is not writable";
        echo "   ⚠️  Storage directory is NOT writable (chmod 775 required)\n";
    }
} else {
    $errors[] = "Storage directory not found";
    echo "   ❌ Storage directory - NOT FOUND\n";
}

// Summary
echo "\n" . str_repeat("=", 60) . "\n";
echo "=== Verification Summary ===\n";

if (empty($errors) && empty($warnings)) {
    echo "✅ ALL CHECKS PASSED - Installation is complete!\n";
    echo "\nNext steps:\n";
    echo "1. Copy .env.example to .env\n";
    echo "2. Configure database in .env\n";
    echo "3. Run: php artisan key:generate\n";
    echo "4. Run: php artisan migrate\n";
    echo "5. Run: php artisan db:seed --class=RolePermissionSeeder\n";
    echo "6. Run: php artisan storage:link\n";
    echo "7. Access your domain to use the web installer\n";
    exit(0);
} else {
    if (!empty($errors)) {
        echo "❌ ERRORS FOUND:\n";
        foreach ($errors as $error) {
            echo "   - {$error}\n";
        }
    }
    
    if (!empty($warnings)) {
        echo "\n⚠️  WARNINGS:\n";
        foreach ($warnings as $warning) {
            echo "   - {$warning}\n";
        }
    }
    
    echo "\n💡 SOLUTIONS:\n";
    if (in_array("Vendor directory not found", $errors) || in_array("Missing package: nwidart/laravel-modules", $errors)) {
        echo "   - Vendor directory is missing or incomplete\n";
        echo "   - Re-extract the ZIP file completely\n";
        echo "   - Or run: composer install --no-dev --optimize-autoloader --ignore-platform-reqs\n";
    }
    
    if (in_array("Storage directory is not writable", $warnings)) {
        echo "   - Set permissions: chmod -R 775 storage bootstrap/cache\n";
    }
    
    exit(1);
}

