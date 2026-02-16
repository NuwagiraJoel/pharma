<?php
/**
 * Simple Installer Test - Bypasses Laravel to test basic functionality
 * Access: http://yourdomain.com/test-install.php
 * 
 * This helps diagnose if the issue is with Laravel bootstrap or something else
 */

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Installer Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 50px; background: #f5f5f5; }
        .success { background: #c8e6c9; padding: 20px; border-radius: 5px; margin: 10px 0; }
        .error { background: #ffcdd2; padding: 20px; border-radius: 5px; margin: 10px 0; }
        .info { background: #e3f2fd; padding: 20px; border-radius: 5px; margin: 10px 0; }
        h1 { color: #1976d2; }
        code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
    <h1>🔍 Installer Test - Basic Checks</h1>
    
    <?php
    $checks = [];
    
    // Check vendor
    $vendorPath = __DIR__ . '/../vendor/autoload.php';
    $checks['vendor'] = file_exists($vendorPath);
    
    // Check bootstrap
    $bootstrapPath = __DIR__ . '/../bootstrap/app.php';
    $checks['bootstrap'] = file_exists($bootstrapPath);
    
    // Check .env.example
    $envExample = __DIR__ . '/../.env.example';
    $checks['env_example'] = file_exists($envExample);
    
    // Check storage directories
    $storageDirs = [
        'storage/framework/sessions' => __DIR__ . '/../storage/framework/sessions',
        'storage/framework/cache' => __DIR__ . '/../storage/framework/cache',
        'storage/logs' => __DIR__ . '/../storage/logs',
    ];
    
    foreach ($storageDirs as $name => $path) {
        $checks[$name] = is_dir($path) && is_writable($path);
    }
    
    // Try to bootstrap Laravel
    $laravelWorks = false;
    $laravelError = null;
    
    if ($checks['vendor'] && $checks['bootstrap']) {
        try {
            require $vendorPath;
            $app = require $bootstrapPath;
            $laravelWorks = true;
        } catch (\Throwable $e) {
            $laravelError = $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine();
        }
    }
    
    // Display results
    foreach ($checks as $name => $result) {
        if ($result) {
            echo '<div class="success">✅ ' . htmlspecialchars($name) . ': OK</div>';
        } else {
            echo '<div class="error">❌ ' . htmlspecialchars($name) . ': FAILED</div>';
        }
    }
    
    if ($laravelWorks) {
        echo '<div class="success">✅ Laravel Bootstrap: SUCCESS</div>';
        echo '<div class="info"><strong>Next Step:</strong> <a href="/install/welcome">Try Installer →</a></div>';
    } else {
        echo '<div class="error">❌ Laravel Bootstrap: FAILED</div>';
        if ($laravelError) {
            echo '<div class="error"><strong>Error:</strong> ' . htmlspecialchars($laravelError) . '</div>';
        }
    }
    ?>
    
    <hr style="margin: 30px 0;">
    <div class="info">
        <h3>📋 What This Test Does:</h3>
        <ul>
            <li>Checks if basic files exist (vendor, bootstrap, .env.example)</li>
            <li>Checks if storage directories are writable</li>
            <li>Attempts to bootstrap Laravel</li>
            <li>Shows the actual error if Laravel fails to bootstrap</li>
        </ul>
        <p><strong>If Laravel Bootstrap fails, the error message above will tell you exactly what's wrong.</strong></p>
    </div>
</body>
</html>

