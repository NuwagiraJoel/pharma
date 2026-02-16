<?php
/**
 * Diagnostic Check Script
 * Access this file directly to check if the server is configured correctly
 * URL: http://yourdomain.com/check.php (if document root is public/)
 * URL: http://yourdomain.com/public/check.php (if document root is project root)
 */

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Server Configuration Check</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #1976d2; }
        .check { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .success { background: #c8e6c9; color: #2e7d32; }
        .error { background: #ffcdd2; color: #c62828; }
        .warning { background: #fff9c4; color: #f57f17; }
        .info { background: #e3f2fd; color: #1976d2; }
        code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Server Configuration Check</h1>
        <p>This diagnostic script helps identify configuration issues.</p>
        
        <?php
        $checks = [];
        
        // Check PHP version
        $phpVersion = PHP_VERSION;
        $phpOk = version_compare($phpVersion, '8.2.0', '>=');
        $checks[] = [
            'name' => 'PHP Version',
            'status' => $phpOk ? 'success' : 'error',
            'message' => $phpOk ? "PHP $phpVersion (✅ OK)" : "PHP $phpVersion (❌ Need 8.2+)"
        ];
        
        // Check vendor directory
        $vendorPath = __DIR__ . '/../vendor/autoload.php';
        $vendorExists = file_exists($vendorPath);
        $checks[] = [
            'name' => 'Vendor Directory',
            'status' => $vendorExists ? 'success' : 'error',
            'message' => $vendorExists ? 'vendor/autoload.php found ✅' : 'vendor/autoload.php MISSING ❌'
        ];
        
        // Check .env.example
        $envExample = __DIR__ . '/../.env.example';
        $envExampleExists = file_exists($envExample);
        $checks[] = [
            'name' => '.env.example File',
            'status' => $envExampleExists ? 'success' : 'error',
            'message' => $envExampleExists ? '.env.example found ✅' : '.env.example MISSING ❌'
        ];
        
        // Check .env
        $envFile = __DIR__ . '/../.env';
        $envExists = file_exists($envFile);
        $checks[] = [
            'name' => '.env File',
            'status' => $envExists ? 'success' : 'warning',
            'message' => $envExists ? '.env exists ✅' : '.env missing (will be created automatically) ⚠️'
        ];
        
        // Check storage directories
        $storageDirs = [
            'storage/framework/sessions' => __DIR__ . '/../storage/framework/sessions',
            'storage/framework/cache' => __DIR__ . '/../storage/framework/cache',
            'storage/logs' => __DIR__ . '/../storage/logs',
            'bootstrap/cache' => __DIR__ . '/../bootstrap/cache',
        ];
        
        foreach ($storageDirs as $name => $path) {
            $exists = is_dir($path);
            $writable = $exists && is_writable($path);
            $checks[] = [
                'name' => $name,
                'status' => $writable ? 'success' : ($exists ? 'warning' : 'error'),
                'message' => $writable ? "$name exists and writable ✅" : ($exists ? "$name exists but not writable ⚠️" : "$name MISSING ❌")
            ];
        }
        
        // Check public/build
        $buildManifest = __DIR__ . '/build/manifest.json';
        $buildExists = file_exists($buildManifest);
        $checks[] = [
            'name' => 'Frontend Assets',
            'status' => $buildExists ? 'success' : 'error',
            'message' => $buildExists ? 'public/build/manifest.json found ✅' : 'public/build/manifest.json MISSING ❌'
        ];
        
        // Check file paths
        $basePath = dirname(__DIR__);
        $publicPath = __DIR__;
        
        $checks[] = [
            'name' => 'File Paths',
            'status' => 'info',
            'message' => "Base Path: <code>$basePath</code><br>Public Path: <code>$publicPath</code>"
        ];
        
        // Display results
        foreach ($checks as $check) {
            echo '<div class="check ' . $check['status'] . '">';
            echo '<strong>' . $check['name'] . ':</strong> ' . $check['message'];
            echo '</div>';
        }
        
        // Overall status
        $hasErrors = false;
        $hasWarnings = false;
        foreach ($checks as $check) {
            if ($check['status'] === 'error') $hasErrors = true;
            if ($check['status'] === 'warning') $hasWarnings = true;
        }
        
        echo '<hr style="margin: 30px 0;">';
        
        if ($hasErrors) {
            echo '<div class="check error">';
            echo '<h2>❌ Issues Found</h2>';
            echo '<p>Please fix the errors above before proceeding with installation.</p>';
            echo '</div>';
        } elseif ($hasWarnings) {
            echo '<div class="check warning">';
            echo '<h2>⚠️ Warnings Found</h2>';
            echo '<p>Some items need attention, but installation may still work.</p>';
            echo '</div>';
        } else {
            echo '<div class="check success">';
            echo '<h2>✅ All Checks Passed</h2>';
            echo '<p>Your server configuration looks good! You can proceed with installation.</p>';
            echo '<p><a href="/install/welcome" style="background: #1976d2; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 10px;">Go to Installer →</a></p>';
            echo '</div>';
        }
        ?>
        
        <hr style="margin: 30px 0;">
        <p style="color: #666; font-size: 12px;">
            <strong>Note:</strong> This is a diagnostic file. You can delete it after installation is complete.
        </p>
    </div>
</body>
</html>

