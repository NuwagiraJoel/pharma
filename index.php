<?php
/**
 * Laravel Root Bootstrap
 * 
 * This file redirects all requests to public/index.php
 * Required for shared hosting where document root cannot be changed
 * 
 * Pharmacy Management Software v2.0.0
 * Developed by Masud Hossen
 * https://codecanyon.net/user/ayaantec
 */

$publicPath = __DIR__ . '/public';
$publicIndex = $publicPath . '/index.php';

// Check if public/index.php exists
if (!file_exists($publicIndex)) {
    http_response_code(500);
    die('
    <!DOCTYPE html>
    <html>
    <head>
        <title>Installation Error - Missing Files</title>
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
            <h1>⚠️ Missing Public Directory</h1>
            <p><strong>The <code>public/index.php</code> file is missing.</strong></p>
            <p>This usually happens when files were not extracted completely from the ZIP file.</p>
            
            <div class="solution">
                <h3>🔧 Solution:</h3>
                <ol>
                    <li><strong>Re-extract the ZIP file completely</strong> - Make sure ALL files are extracted</li>
                    <li><strong>Verify the <code>public/</code> directory exists</strong> and contains <code>index.php</code></li>
                    <li><strong>Check file permissions</strong> - Ensure the web server can read all files</li>
                    <li><strong>If using cPanel:</strong> Use File Manager to extract, not FTP (FTP may skip some files)</li>
                </ol>
                <p><strong>Required files:</strong></p>
                <ul>
                    <li><code>public/index.php</code> ✅</li>
                    <li><code>public/.htaccess</code> ✅</li>
                    <li><code>vendor/autoload.php</code> ✅</li>
                    <li><code>.env.example</code> ✅</li>
                </ul>
            </div>
        </div>
    </body>
    </html>
    ');
}

// Check if vendor directory exists before including
$vendorPath = __DIR__ . '/vendor/autoload.php';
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
            <p><strong>The <code>vendor/</code> directory is missing or incomplete.</strong></p>
            <p>This usually happens when files were not extracted completely from the ZIP file.</p>
            
            <div class="solution">
                <h3>🔧 Solution:</h3>
                <ol>
                    <li><strong>Re-extract the ZIP file completely</strong> - The <code>vendor/</code> directory should contain 9000+ files</li>
                    <li><strong>Verify extraction:</strong> Check that <code>vendor/autoload.php</code> exists</li>
                    <li><strong>If vendor is still missing:</strong> You may need to run <code>composer install --no-dev --optimize-autoloader</code> via SSH or cPanel Terminal</li>
                </ol>
                <p><strong>Note:</strong> The vendor directory is required and should be included in the ZIP file.</p>
            </div>
        </div>
    </body>
    </html>
    ');
}

// Include public/index.php
try {
    require_once $publicIndex;
} catch (\Throwable $e) {
    http_response_code(500);
    $errorMessage = htmlspecialchars($e->getMessage());
    die("
    <!DOCTYPE html>
    <html>
    <head>
        <title>Application Error</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 50px; background: #f5f5f5; }
            .error { background: #ffebee; padding: 30px; border-radius: 8px; max-width: 800px; margin: 0 auto; }
            h1 { color: #d32f2f; }
            .details { background: #fff3cd; padding: 15px; margin-top: 15px; border-radius: 5px; font-family: monospace; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class=\"error\">
            <h1>⚠️ Application Error</h1>
            <p>An error occurred while loading the application.</p>
            <div class=\"details\">
                <strong>Error:</strong> {$errorMessage}<br>
                <small>File: " . htmlspecialchars($e->getFile()) . " (Line: {$e->getLine()})</small>
            </div>
            <p style=\"margin-top: 20px;\">Please check the error logs or contact support.</p>
        </div>
    </body>
    </html>
    ");
}

