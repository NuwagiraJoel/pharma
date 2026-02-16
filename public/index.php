<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Check if vendor directory exists
$vendorPath = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($vendorPath)) {
    http_response_code(500);
    die('
    <!DOCTYPE html>
    <html>
    <head>
        <title>Installation Error - Missing Dependencies</title>
        <style>
            body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f5f5f5; }
            .error { color: #d32f2f; background: #ffebee; padding: 30px; border-radius: 8px; max-width: 700px; margin: 0 auto; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            h1 { margin-top: 0; }
            code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; }
            .solution { background: #e3f2fd; padding: 20px; margin-top: 20px; border-radius: 5px; text-align: left; }
            .solution h3 { margin-top: 0; color: #1976d2; }
        </style>
    </head>
    <body>
        <div class="error">
            <h1>⚠️ Missing Dependencies</h1>
            <p><strong>The vendor directory is missing or incomplete.</strong></p>
            <p>This usually happens when files were not extracted completely from the ZIP file.</p>
            
            <div class="solution">
                <h3>🔧 Solution:</h3>
                <ol>
                    <li><strong>Re-extract the ZIP file completely</strong> - Make sure ALL files are extracted, including the <code>vendor/</code> directory</li>
                    <li><strong>Verify extraction:</strong> The <code>vendor/</code> directory should contain thousands of files (9000+ files)</li>
                    <li><strong>Check file permissions:</strong> Ensure the web server can read all files</li>
                    <li><strong>If vendor is still missing:</strong> You may need to run <code>composer install --no-dev --optimize-autoloader</code> via SSH or cPanel Terminal</li>
                </ol>
                <p><strong>Note:</strong> The vendor directory is required and should be included in the ZIP file. If it\'s missing, please re-download and extract the package.</p>
            </div>
        </div>
    </body>
    </html>
    ');
}

// ============================================
// ENVIRONMENT AWARENESS: Detect Local vs cPanel
// ============================================
$isLocal = false;
$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? null;
$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';

// Detect local environment
if (in_array($remoteAddr, ['127.0.0.1', '::1', 'localhost']) ||
    strpos($host, '.test') !== false ||
    strpos($host, '.local') !== false ||
    strpos($host, 'localhost') !== false ||
    $host === 'localhost' ||
    $host === '127.0.0.1') {
    $isLocal = true;
}

// CRITICAL: Ensure all required directories exist BEFORE Laravel bootstraps
// This must run ALWAYS, not just when not installed, to prevent session errors
// Use 0755 for production (cPanel), 0775 for local
$permissions = $isLocal ? 0775 : 0755;

$requiredDirs = [
    __DIR__ . '/../storage/framework/sessions',
    __DIR__ . '/../storage/framework/cache',
    __DIR__ . '/../storage/framework/cache/data',
    __DIR__ . '/../storage/framework/views',
    __DIR__ . '/../storage/logs',
    __DIR__ . '/../storage/app',
    __DIR__ . '/../storage/app/public',
    __DIR__ . '/../bootstrap/cache',
];

foreach ($requiredDirs as $dir) {
    if (!is_dir($dir)) {
        // Try to create directory with proper permissions
        $created = @mkdir($dir, $permissions, true);
        // Verify it was actually created
        if (!is_dir($dir)) {
            // If mkdir failed, try with different permissions
            @mkdir($dir, 0777, true);
            // Set permissions after creation if possible
            if (is_dir($dir)) {
                @chmod($dir, $permissions);
            }
        }
    }
    // Ensure directory is writable even if it exists
    if (is_dir($dir) && !is_writable($dir)) {
        @chmod($dir, $permissions);
    }
}

// ============================================
// ENVIRONMENT AWARENESS: Remove hot file in production
// ============================================
if (!$isLocal) {
    $hotFile = __DIR__ . '/hot';
    if (file_exists($hotFile)) {
        @unlink($hotFile);
    }
}

// CRITICAL: Force session driver to 'file' if application is not installed
// This must run BEFORE Laravel bootstraps to prevent database connection errors
$installPath = __DIR__ . '/../storage/app/installed';
if (!file_exists($installPath)) {
    // Not installed - force session driver to 'file' via environment
    if (!isset($_ENV['SESSION_DRIVER'])) {
        $_ENV['SESSION_DRIVER'] = 'file';
        putenv('SESSION_DRIVER=file');
    }
    
    // Create .env from .env.example if it doesn't exist
    $envFile = __DIR__ . '/../.env';
    $envExample = __DIR__ . '/../.env.example';
    if (!file_exists($envFile) && file_exists($envExample)) {
        @copy($envExample, $envFile);
        // Set basic permissions
        @chmod($envFile, 0644);
    }
}

// Ensure APP_KEY exists early so the installer can boot
$envFile = __DIR__ . '/../.env';
$fallbackKeyPath = __DIR__ . '/../storage/app/auto_app_key';
$existingKey = getenv('APP_KEY') ?: ($_ENV['APP_KEY'] ?? null);

if (!$existingKey) {
    $envKey = null;
    if (file_exists($envFile)) {
        $envContent = @file_get_contents($envFile);
        if ($envContent !== false && preg_match('/^APP_KEY=(.*)$/m', $envContent, $matches)) {
            $envKey = trim($matches[1]);
        }
    }

    if (empty($envKey)) {
        $fallbackKey = null;
        if (file_exists($fallbackKeyPath)) {
            $fallbackKey = trim((string) @file_get_contents($fallbackKeyPath));
        }
        if (empty($fallbackKey)) {
            $fallbackKey = 'base64:' . base64_encode(random_bytes(32));
            @file_put_contents($fallbackKeyPath, $fallbackKey);
        }

        $_ENV['APP_KEY'] = $fallbackKey;
        putenv('APP_KEY=' . $fallbackKey);

        if (file_exists($envFile) && is_writable($envFile)) {
            $envContent = @file_get_contents($envFile);
            if ($envContent !== false) {
                if (preg_match('/^APP_KEY=.*$/m', $envContent)) {
                    $envContent = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=' . $fallbackKey, $envContent);
                } else {
                    $envContent .= "\nAPP_KEY=" . $fallbackKey . "\n";
                }
                @file_put_contents($envFile, $envContent);
            }
        }
    } else {
        $_ENV['APP_KEY'] = $envKey;
        putenv('APP_KEY=' . $envKey);
    }
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $vendorPath;

// CRITICAL: If accessing installer and Laravel can't bootstrap, show simple installer page
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$isInstallRoute = strpos($requestUri, '/install') === 0 || strpos($requestUri, '/install/') === 0;

// Bootstrap Laravel and handle the request...
try {
    /** @var Application $app */
    $app = require_once __DIR__.'/../bootstrap/app.php';
    $kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
    $response = $kernel->handle(
        $request = Request::capture()
    );
    $response->send();
    $kernel->terminate($request, $response);
} catch (\Throwable $e) {
    // CRITICAL: Always show detailed error in development or with ?debug=1
    $showDebug = $isInstallRoute || env('APP_DEBUG', false);
    
    if ($showDebug) {
        http_response_code(500);
        die('
        <!DOCTYPE html>
        <html>
        <head>
            <title>Installation Error</title>
            <style>
                body { font-family: Arial, sans-serif; padding: 50px; background: #f5f5f5; }
                .error { background: #ffebee; padding: 30px; border-radius: 8px; max-width: 800px; margin: 0 auto; }
                h1 { color: #d32f2f; }
                .solution { background: #e3f2fd; padding: 20px; margin-top: 20px; border-radius: 5px; }
                code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; }
            </style>
        </head>
        <body>
            <div class="error">
                <h1>⚠️ Installation Error</h1>
                <p>The application encountered an error while bootstrapping.</p>
                <div class="solution">
                    <h3>Error Details:</h3>
                    <p><strong>' . htmlspecialchars($e->getMessage()) . '</strong></p>
                    <p><small>File: ' . htmlspecialchars($e->getFile()) . ' (Line: ' . $e->getLine() . ')</small></p>
                    <h3>Possible Solutions:</h3>
                    <ol>
                        <li>Check file permissions: <code>chmod -R 755 storage bootstrap/cache</code></li>
                        <li>Verify PHP version is 8.2 or higher</li>
                        <li>Check that <code>vendor/</code> directory exists and is complete</li>
                        <li>Verify <code>.env.example</code> exists and copy it to <code>.env</code></li>
                        <li>Check error logs: <code>storage/logs/laravel.log</code></li>
                    </ol>
                    <p><strong>Enable <code>APP_DEBUG=true</code> in <code>.env</code> to see full error details.</strong></p>
                </div>
            </div>
        </body>
        </html>
        ');
    }
    // Show helpful error message for installation issues
    http_response_code(500);
    $isInstalled = file_exists(__DIR__ . '/../storage/app/installed');
    $errorMessage = $e->getMessage();
    $errorFile = $e->getFile();
    $errorLine = $e->getLine();
    
    // Check if it's a common installation error
    $isEnvError = strpos($errorMessage, '.env') !== false || strpos($errorMessage, 'APP_KEY') !== false;
    $isDbError = strpos($errorMessage, 'database') !== false || strpos($errorMessage, 'SQLSTATE') !== false;
    
    // Show details if debug mode is enabled OR if ?debug=1 is in URL OR if not installed
    $showDetails = !$isInstalled || env('APP_DEBUG', false) || ini_get('display_errors');
    
    die('
    <!DOCTYPE html>
    <html>
    <head>
        <title>Application Error</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 50px; background: #f5f5f5; }
            .error { background: #ffebee; padding: 30px; border-radius: 8px; max-width: 800px; margin: 0 auto; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            h1 { color: #d32f2f; margin-top: 0; }
            .solution { background: #e3f2fd; padding: 20px; margin-top: 20px; border-radius: 5px; }
            .solution h3 { margin-top: 0; color: #1976d2; }
            code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; }
            .details { background: #fff3cd; padding: 15px; margin-top: 15px; border-radius: 5px; font-family: monospace; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="error">
            <h1>⚠️ Application Error</h1>
            ' . ($isInstalled ? '<p>The application encountered an error. Please check the error logs.</p>' : '<p>The application is not yet installed. Please use the web installer.</p>') . '
            
            ' . ($isEnvError ? '
            <div class="solution">
                <h3>🔧 Environment File Issue:</h3>
                <p>The application needs a <code>.env</code> file. Please ensure:</p>
                <ol>
                    <li><code>.env.example</code> exists in the root directory</li>
                    <li>Copy <code>.env.example</code> to <code>.env</code></li>
                    <li>Set proper file permissions (644)</li>
                </ol>
            </div>
            ' : '') . '
            
            ' . ($isDbError && !$isInstalled ? '
            <div class="solution">
                <h3>🔧 Database Configuration:</h3>
                <p>This is normal before installation. Please:</p>
                <ol>
                    <li>Access the web installer at: <code>' . (isset($_SERVER['HTTP_HOST']) ? 'http://' . $_SERVER['HTTP_HOST'] : 'your-domain.com') . '/install/welcome</code></li>
                    <li>Follow the installation wizard</li>
                    <li>The installer will configure the database automatically</li>
                </ol>
            </div>
            ' : '') . '
            
            ' . ($showDetails ? '
            <div class="details">
                <strong>Error Details:</strong><br>
                ' . htmlspecialchars($errorMessage) . '<br>
                <small>File: ' . htmlspecialchars($errorFile) . ' (Line: ' . $errorLine . ')</small>
                <br><br>
                <strong>Stack Trace:</strong><br>
                <pre style="font-size: 11px; overflow-x: auto;">' . htmlspecialchars($e->getTraceAsString()) . '</pre>
            </div>
            ' : '
            <div class="solution">
                <h3>🔍 Enable Debug Mode:</h3>
                <p>Set <code>APP_DEBUG=true</code> in <code>.env</code> to see detailed error information.</p>
            </div>
            ') . '
            
            <div class="solution">
                <h3>📋 Next Steps:</h3>
                <ol>
                    <li>Check file permissions: <code>storage/</code> and <code>bootstrap/cache/</code> should be writable (755)</li>
                    <li>Verify PHP version is 8.2 or higher</li>
                    <li>Check error logs: <code>storage/logs/laravel.log</code></li>
                    <li>If not installed, access: <code>/install/welcome</code></li>
                </ol>
            </div>
        </div>
    </body>
    </html>
    ');
}
