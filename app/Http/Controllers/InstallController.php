<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Schema\Blueprint;
use App\Models\User;
use App\Models\Menu;
use App\Models\Setting;
use App\Models\ModuleRecord;
use App\Services\EnvironmentDetector;
use App\Modules\Licensing\Services\LicenseManager;
use Spatie\Permission\Models\Role;
use Nwidart\Modules\Facades\Module as NwModule;
use App\Helpers\ModuleHelper;

class InstallController extends Controller
{
    protected $installPath;
    protected $environmentDetector;

    public function __construct()
    {
        $this->installPath = storage_path('app/installed');
        $this->environmentDetector = new EnvironmentDetector();
    }

    /**
     * Check if application is already installed
     */
    public function checkInstallation()
    {
        if ($this->isInstalled()) {
            return redirect()->route('dashboard');
        }
        return redirect()->route('install.welcome');
    }

    /**
     * Show welcome/requirements page
     */
    public function welcome()
    {
        // CRITICAL: Check installation status using same logic as middleware
        // Prevent redirect loops by ensuring consistent checks
        $isInstalled = $this->isInstalled();

        if ($isInstalled) {
            // App is installed - redirect to dashboard
            // But check if we're already on dashboard to prevent loops
            try {
                return redirect()->route('dashboard');
            } catch (\Exception $e) {
                // Route might not exist - redirect to home
                return redirect('/');
            }
        }

        try {
            // Run preflight checks before using session
            $preflightResult = $this->runPreflightChecks();
            if (!$preflightResult['success']) {
                return response()->view('install.error', [
                    'title' => 'Pre-installation Check Failed',
                    'message' => $preflightResult['message'],
                    'details' => $preflightResult['details'] ?? [],
                    'environment' => $this->environmentDetector->label()
                ], 500);
            }

            $requirements = $this->checkRequirements();
            $permissions = $this->checkPermissions();
            $environment = $this->environmentDetector->label();
            $documentRoot = $this->checkDocumentRoot();

            return view('install.welcome', compact('requirements', 'permissions', 'environment', 'documentRoot'));
        } catch (\Throwable $e) {
            // If view rendering fails, return simple HTML response
            return response('
            <!DOCTYPE html>
            <html>
            <head>
                <title>Installation - Requirements Check</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 50px; background: #f5f5f5; }
                    .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; }
                    h1 { color: #1976d2; }
                    .error { background: #ffebee; padding: 20px; border-radius: 5px; margin: 20px 0; }
                    .info { background: #e3f2fd; padding: 20px; border-radius: 5px; margin: 20px 0; }
                    code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; }
                </style>
            </head>
            <body>
                <div class="container">
                    <h1>⚠️ Installation Error</h1>
                    <div class="error">
                        <p><strong>Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>
                        <p><small>File: ' . htmlspecialchars($e->getFile()) . ' (Line: ' . $e->getLine() . ')</small></p>
                    </div>
                    <div class="info">
                        <h3>🔧 Troubleshooting:</h3>
                        <ol>
                            <li>Check file permissions: <code>chmod -R 755 storage bootstrap/cache</code></li>
                            <li>Verify PHP version is 8.2 or higher</li>
                            <li>Check error logs: <code>storage/logs/laravel.log</code></li>
                            <li>Run diagnostics: <a href="' . route('install.diagnostics') . '">' . route('install.diagnostics') . '</a></li>
                        </ol>
                    </div>
                </div>
            </body>
            </html>
            ', 500);
        }
    }

    /**
     * Show diagnostics page (pre-install only)
     */
    public function diagnostics()
    {
        if ($this->isInstalled()) {
            return redirect()->route('dashboard');
        }

        $appliedPending = false;
        if (request()->boolean('apply_pending')) {
            $appliedPending = $this->applyPendingEnvIfPossible();
        }

        $environment = $this->environmentDetector->label();
        $isLocal = $this->environmentDetector->isLocalLike();
        $isShared = $this->environmentDetector->isSharedHostingLike();
        $envFile = base_path('.env');
        $envExists = File::exists($envFile);
        $envWritable = $envExists ? is_writable($envFile) : is_writable(base_path());
        $pendingEnv = File::exists($this->getPendingEnvPath());

        // Check storage and bootstrap/cache writability
        $storageWritable = is_writable(storage_path());
        $bootstrapCacheWritable = is_writable(base_path('bootstrap/cache'));

        // Check if bootstrap/cache/*.php exists
        $bootstrapCacheFiles = glob(base_path('bootstrap/cache/*.php'));
        $hasBootstrapCache = !empty($bootstrapCacheFiles);
        $canDeleteBootstrapCache = false;
        if ($hasBootstrapCache) {
            $canDeleteBootstrapCache = is_writable(base_path('bootstrap/cache'));
        }

        // Check exec availability
        $execAvailable = $this->canRunShellCommands();
        $composerAvailable = false;
        $npmAvailable = false;

        if ($execAvailable) {
            $composerAvailable = $this->hasBinary('composer');
            $npmAvailable = $this->hasBinary('npm');
        }

        // Check required directories
        $requiredDirs = [
            'storage/framework/sessions' => storage_path('framework/sessions'),
            'storage/framework/views' => storage_path('framework/views'),
            'storage/framework/cache/data' => storage_path('framework/cache/data'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ];

        $dirStatus = [];
        foreach ($requiredDirs as $name => $path) {
            $dirStatus[$name] = [
                'exists' => is_dir($path),
                'writable' => is_writable($path),
                'path' => $path,
            ];
        }

        return view('install.diagnostics', compact(
            'environment',
            'isLocal',
            'isShared',
            'envExists',
            'envWritable',
            'pendingEnv',
            'appliedPending',
            'storageWritable',
            'bootstrapCacheWritable',
            'hasBootstrapCache',
            'canDeleteBootstrapCache',
            'execAvailable',
            'composerAvailable',
            'npmAvailable',
            'dirStatus'
        ));
    }

    /**
     * Show database configuration page
     */
    public function database()
    {
        if ($this->isInstalled()) {
            return redirect()->route('dashboard');
        }

        // Run preflight before using session
        $preflightResult = $this->runPreflightChecks();
        if (!$preflightResult['success']) {
            return redirect()->route('install.welcome')
                ->with('error', $preflightResult['message']);
        }

        $environment = $this->environmentDetector->label();
        return view('install.database', compact('environment'));
    }

    /**
     * Test database connection
     */
    public function testDatabase(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'host' => 'required|string',
            'port' => 'required|integer',
            'database' => 'required|string',
            'username' => 'required|string',
            'password' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Validate database credentials based on environment
        $isShared = $this->environmentDetector->isSharedHostingLike();
        if ($isShared && (empty($request->username) || $request->username === 'root')) {
            return response()->json([
                'success' => false,
                'message' => 'For shared hosting, you cannot use "root" as the database username. Please use a database user created in cPanel.'
            ], 422);
        }

        if (empty($request->database)) {
            return response()->json([
                'success' => false,
                'message' => 'Database name is required'
            ], 422);
        }

        try {
            $connection = [
                'driver' => 'mysql',
                'host' => $request->host,
                'port' => $request->port,
                'database' => $request->database,
                'username' => $request->username,
                'password' => $request->password,
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
            ];

            // Test connection
            config(['database.connections.test' => $connection]);
            DB::connection('test')->getPdo();

            return response()->json([
                'success' => true,
                'message' => 'Database connection successful!'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Database connection failed: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Show installation progress page
     */
    public function install(Request $request)
    {
        if ($this->isInstalled()) {
            return redirect()->route('dashboard');
        }

        // Set INSTALLING flag in .env
        $this->setInstallingFlag(true);

        // Run preflight before using session
        $preflightResult = $this->runPreflightChecks();
        if (!$preflightResult['success']) {
            $this->setInstallingFlag(false);
            return redirect()->route('install.welcome')
                ->with('error', $preflightResult['message']);
        }

        $validator = Validator::make($request->all(), [
            'host' => 'required|string',
            'port' => 'required|integer',
            'database' => 'required|string',
            'username' => 'required|string',
            'password' => 'nullable|string',
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email',
            'admin_password' => 'required|string|min:6',
            'app_name' => 'required|string|max:255',
            'app_url' => 'required|url',
            'purchase_code' => 'nullable|string|min:36|max:36',
            'force_production' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->route('install.database')
                ->withErrors($validator)
                ->withInput();
        }

        // Validate database credentials based on environment
        $isShared = $this->environmentDetector->isSharedHostingLike();
        if ($isShared && (empty($request->username) || $request->username === 'root')) {
            return redirect()->route('install.database')
                ->withErrors(['username' => 'For shared hosting, you cannot use "root" as the database username. Please use a database user created in cPanel.'])
                ->withInput();
        }

        if (empty($request->database) || empty($request->username)) {
            return redirect()->route('install.database')
                ->withErrors(['database' => 'Database name and username are required.'])
                ->withInput();
        }

        $forceProduction = $request->has('force_production') ? $request->boolean('force_production') : true;

        // Store installation data in session (now safe - preflight has run)
        $installData = [
            'db' => [
                'host' => $request->host,
                'port' => $request->port,
                'database' => $request->database,
                'username' => $request->username,
                'password' => $request->password,
            ],
            'admin' => [
                'name' => $request->admin_name,
                'email' => $request->admin_email,
                'password' => $request->admin_password,
            ],
            'app' => [
                'name' => $request->app_name,
                'url' => $request->app_url,
            ],
            'licensing' => [
                'purchase_code' => $request->purchase_code,
            ],
            'env' => [
                'force_production' => $forceProduction,
            ],
        ];
        session(['install' => $installData]);
        $this->persistInstallPayload($installData);

        $environment = $this->environmentDetector->label();
        $pendingEnv = File::exists($this->getPendingEnvPath());
        $envFile = base_path('.env');
        $envWritable = File::exists($envFile) ? is_writable($envFile) : is_writable(base_path());

        return view('install.progress', compact('environment', 'pendingEnv', 'envWritable'));
    }

    /**
     * Execute installation steps via AJAX
     */
    public function executeStep(Request $request)
    {
        $isInstalling = env('INSTALLING', 'false') === 'true'
            || File::exists(storage_path('app/installing'));
        if ($this->isInstalled() && !$isInstalling) {
            return response()->json([
                'success' => false,
                'message' => 'Application is already installed'
            ], 403);
        }

        $step = $request->input('step');
        $installData = session('install');

        if (!$installData && $step !== 'preflight') {
            $installData = $this->loadInstallPayload();
            if ($installData) {
                session(['install' => $installData]);
            }
        }

        if (!$installData && $step !== 'preflight') {
            return response()->json([
                'success' => false,
                'message' => 'Installation data not found. Please start over.'
            ], 400);
        }

        try {
            if ($installData) {
                $this->applyPendingEnvIfPossible();
                $this->applyRuntimeConfig($installData);
            }
            switch ($step) {
                case 'preflight':
                    $result = $this->runPreflightChecks();
                    if (!$result['success']) {
                        return response()->json([
                            'success' => false,
                            'message' => $result['message'],
                            'details' => $result['details'] ?? []
                        ], 500);
                    }

                    // Check document root
                    $docRootCheck = $this->checkDocumentRoot();
                    if (!$docRootCheck['can_proceed']) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Document root configuration issue detected',
                            'details' => [
                                'Document root is not set to /public folder.',
                                'Please set your domain\'s document root to the /public folder in cPanel, or ensure root .htaccess file exists.',
                            ],
                            'docroot_warning' => true,
                        ], 422);
                    }

                    return response()->json([
                        'success' => true,
                        'message' => 'Preflight checks passed',
                        'next_step' => 'check_permissions'
                    ]);

                case 'check_permissions':
                    $permissions = $this->checkPermissions();
                    $hasErrors = false;
                    $errors = [];

                    if (!$permissions['storage']['writable']) {
                        $hasErrors = true;
                        $errors[] = 'Storage directory is not writable';
                    }
                    if (!$permissions['bootstrap_cache']['writable']) {
                        $hasErrors = true;
                        $errors[] = 'Bootstrap cache directory is not writable';
                    }

                    if ($hasErrors) {
                        return response()->json([
                            'success' => false,
                            'message' => 'File permissions need to be fixed',
                            'details' => $errors,
                            'permissions_help' => true,
                        ], 422);
                    }

                    return response()->json([
                        'success' => true,
                        'message' => 'File permissions are correct',
                        'next_step' => 'update_env'
                    ]);

                case 'update_env':
                    $envResult = $this->updateEnvFile($installData);
                    if (!empty($envResult['pending'])) {
                        $this->addInstallWarning('Unable to write .env (permission issue). Settings saved temporarily and will be applied once .env becomes writable.');
                    }
                    return response()->json([
                        'success' => true,
                        'message' => !empty($envResult['pending'])
                            ? 'Environment saved temporarily (permission issue). Continue installation.'
                            : 'Environment file updated',
                        'next_step' => 'test_db'
                    ]);

                case 'test_db':
                    $this->testDatabaseConnection($installData['db']);
                    return response()->json([
                        'success' => true,
                        'message' => 'Database connection verified',
                        'next_step' => $this->canRunShellCommands() && $this->hasBinary('composer') ? 'install_dependencies' : 'run_migrations'
                    ]);

                case 'install_dependencies':
                    if (File::exists(base_path('vendor/autoload.php'))) {
                        $this->addInstallWarning('vendor/ already present. Skipping Composer install.');
                        return response()->json([
                            'success' => true,
                            'message' => 'Dependencies already present - skipping Composer install.',
                            'next_step' => 'run_migrations',
                            'skipped' => true
                        ]);
                    }
                    if ($this->environmentDetector->isSharedHostingLike()) {
                        $this->addInstallWarning('Composer is not required on shared hosting when vendor/ is included. Skipping.');
                        return response()->json([
                            'success' => true,
                            'message' => 'Shared hosting detected - skipping Composer install.',
                            'next_step' => 'run_migrations',
                            'skipped' => true
                        ]);
                    }
                    if (!$this->canRunShellCommands() || !$this->hasBinary('composer')) {
                        $this->addInstallWarning('Composer is not available. Please upload the vendor/ folder manually before using the app.');
                        return response()->json([
                            'success' => true,
                            'message' => 'Composer not available - skipping dependency installation. Please upload vendor/ folder manually.',
                            'next_step' => 'run_migrations',
                            'skipped' => true
                        ]);
                    }
                    $this->installDependencies();
                    return response()->json([
                        'success' => true,
                        'message' => 'Dependencies installed',
                        'next_step' => $this->canRunShellCommands() && $this->hasBinary('npm') ? 'build_assets' : 'run_migrations'
                    ]);

                case 'build_assets':
                    if (!$this->canRunShellCommands() || !$this->hasBinary('npm')) {
                        $this->addInstallWarning('NPM is not available. Please upload the public/build folder (Vite build) manually.');
                        return response()->json([
                            'success' => true,
                            'message' => 'NPM not available - skipping asset build. Please upload public/build folder manually.',
                            'next_step' => 'run_migrations',
                            'skipped' => true
                        ]);
                    }
                    $this->buildAssets();
                    return response()->json([
                        'success' => true,
                        'message' => 'Frontend assets built',
                        'next_step' => 'run_migrations'
                    ]);

                case 'run_migrations':
                    $this->runMigrations();
                    return response()->json([
                        'success' => true,
                        'message' => 'Database migrations completed',
                        'next_step' => 'verify_license'
                    ]);

                case 'verify_license':
                    $purchaseCode = $installData['licensing']['purchase_code'] ?? null;
                    $isLocal = $this->environmentDetector->isLocalLike();
                    $hasDeveloperLicense = app(LicenseManager::class)->isValid();

                    if (empty($purchaseCode)) {
                        if ($isLocal) {
                            app(LicenseManager::class)->ensureLocalFingerprint();
                            return response()->json([
                                'success' => true,
                                'message' => 'License verification skipped (local installation)',
                                'next_step' => 'create_sessions_table',
                                'skipped' => true
                            ]);
                        }
                        if ($hasDeveloperLicense) {
                            return response()->json([
                                'success' => true,
                                'message' => 'License verification skipped (developer license detected)',
                                'next_step' => 'create_sessions_table',
                                'skipped' => true
                            ]);
                        }
                        return response()->json([
                            'success' => false,
                            'message' => 'Purchase code is required for this installation.'
                        ], 422);
                    }

                    $verification = app(LicenseManager::class)->verify($purchaseCode);
                    if (!($verification['valid'] ?? false)) {
                        if ($isLocal) {
                            $this->addInstallWarning('License verification failed on local install. You can verify later from Admin > License.');
                            return response()->json([
                                'success' => true,
                                'message' => $verification['message'] ?? 'License verification failed (skipped on local)',
                                'next_step' => 'create_sessions_table',
                                'skipped' => true
                            ]);
                        }
                        return response()->json([
                            'success' => false,
                            'message' => $verification['message'] ?? 'Invalid purchase code. Please verify and try again.'
                        ], 422);
                    }

                    if (Schema::hasTable('settings')) {
                        Setting::set('licensing.purchase_code', $purchaseCode, 'licensing', 'Envato purchase code');
                    } else {
                        $this->addInstallWarning('License verified but settings table not found. Please verify again from Admin > License.');
                    }

                    return response()->json([
                        'success' => true,
                        'message' => 'License verified successfully',
                        'next_step' => 'create_sessions_table'
                    ]);

                case 'create_sessions_table':
                    $sessionsCreated = $this->ensureSessionsTable();
                    if (!$sessionsCreated) {
                        $this->addInstallWarning('Sessions table could not be created. Session driver will remain as file.');
                        return response()->json([
                            'success' => true,
                            'message' => 'Sessions table skipped',
                            'next_step' => 'switch_session_driver',
                            'skipped' => true
                        ]);
                    }
                    return response()->json([
                        'success' => true,
                        'message' => 'Sessions table created',
                        'next_step' => 'switch_session_driver'
                    ]);

                case 'switch_session_driver':
                    $switched = $this->switchSessionDriver();
                    if (!$switched) {
                        return response()->json([
                            'success' => true,
                            'message' => 'Session driver left as file',
                            'next_step' => 'enable_modules',
                            'skipped' => true
                        ]);
                    }
                    return response()->json([
                        'success' => true,
                        'message' => 'Session driver switched to database',
                        'next_step' => 'enable_modules'
                    ]);

                case 'enable_modules':
                    $this->enableRequiredModules();
                    $this->ensureCoreMigrations();
                    $this->ensureProductMigrations();
                    $this->ensureEcommerceMigrations();
                    return response()->json([
                        'success' => true,
                        'message' => 'Required modules enabled',
                        'next_step' => 'seed_database'
                    ]);

                case 'seed_database':
                    $this->ensureCoreMigrations();
                    $this->ensureProductMigrations();
                    $this->ensureEcommerceMigrations();
                    $this->seedDatabase($installData['admin']);
                    return response()->json([
                        'success' => true,
                        'message' => 'Database seeded',
                        'next_step' => 'validate_menus'
                    ]);

                case 'validate_menus':
                    $result = $this->validateMenusAndDisableDeadLinks();
                    return response()->json([
                        'success' => true,
                        'message' => $result['message'],
                        'disabled_count' => count($result['disabled'] ?? []),
                        'checked' => $result['checked'] ?? 0,
                        'next_step' => 'post_install'
                    ]);

                case 'post_install':
                    $this->runPostInstallHardening();
                    return response()->json([
                        'success' => true,
                        'message' => 'Post-install optimization completed',
                        'next_step' => 'complete'
                    ]);

                case 'complete':
                    // Final cleanup and optimization
                    try {
                        // Clear all caches one final time
                        Artisan::call('optimize:clear');
                    } catch (\Exception $e) {
                        // Ignore - might fail if cache driver is database and DB not ready
                        Log::warning('Final optimize:clear warning: ' . $e->getMessage());
                    }

                    // Create storage symlink if possible
                    try {
                        $link = public_path('storage');
                        $target = storage_path('app/public');
                        if (File::exists($target) && !File::exists($link) && PHP_OS_FAMILY !== 'Windows') {
                            @symlink($target, $link);
                        }
                    } catch (\Exception $e) {
                        // Ignore - symlink creation might fail
                        Log::warning('Storage symlink creation warning: ' . $e->getMessage());
                    }

                    $this->createInstallLock();
                    session()->forget('install');
                    return response()->json([
                        'success' => true,
                        'message' => 'Installation completed successfully!',
                        'redirect' => route('install.complete')
                    ]);

                default:
                    return response()->json([
                        'success' => false,
                        'message' => 'Unknown step: ' . $step
                    ], 400);
            }
        } catch (\Exception $e) {
            Log::error('Installation error at step ' . $step . ': ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'step' => $step
            ], 500);
        }
    }

    /**
     * Show installation complete page
     */
    public function complete()
    {
        if (!$this->isInstalled()) {
            return redirect()->route('install.welcome');
        }

        // Auto-sync existing products to Ecommerce after installation
        try {
            if (class_exists(\App\Modules\Ecommerce\Models\EcommerceProduct::class)) {
                Artisan::call('ecommerce:sync-products', ['--quiet' => true]);
                Log::info('Products synced to Ecommerce after installation');
            }
        } catch (\Exception $e) {
            // Silently fail - don't block installation completion
            Log::debug('Auto-sync to Ecommerce after installation failed: ' . $e->getMessage());
        }

        $installData = session('install');
        if (!$installData) {
            $installData = $this->loadInstallPayload();
        }

        $adminName = null;
        $adminEmail = null;
        $adminPassword = null;
        if (!empty($installData['admin'])) {
            $adminName = $installData['admin']['name'] ?? null;
            $adminEmail = $installData['admin']['email'] ?? null;
            $adminPassword = $installData['admin']['password'] ?? null;
        }

        if (session()->has('install')) {
            session()->forget('install');
        }

        $payloadPath = $this->getInstallPayloadPath();
        if (File::exists($payloadPath)) {
            File::delete($payloadPath);
        }
        $pendingPath = $this->getPendingEnvPath();
        if (File::exists($pendingPath)) {
            File::delete($pendingPath);
        }

        return view('install.complete', compact('adminName', 'adminEmail', 'adminPassword'));
    }

    /**
     * Check if application is installed
     * CRITICAL: Must use same logic as middleware to prevent redirect loops
     * Uses Setting::isInstalled() which handles already-installed systems
     */
    protected function isInstalled()
    {
        // Use Setting::isInstalled() which handles:
        // 1. File lock check (fastest)
        // 2. Database settings table check
        // 3. Users table check (for already-installed systems)
        try {
            return \App\Models\Setting::isInstalled();
        } catch (\Exception $e) {
            // Fallback to file check if Setting::isInstalled() fails
            return File::exists($this->installPath);
        }
    }

    /**
     * Set INSTALLING flag in .env
     */
    protected function setInstallingFlag(bool $installing): void
    {
        $envFile = base_path('.env');
        if (File::exists($envFile)) {
            $envContent = File::get($envFile);

            if ($installing) {
                if (preg_match('/^INSTALLING=.*$/m', $envContent)) {
                    $envContent = preg_replace('/^INSTALLING=.*$/m', 'INSTALLING=true', $envContent);
                } else {
                    $envContent .= "\nINSTALLING=true\n";
                }
            } else {
                $envContent = preg_replace('/^INSTALLING=.*\n?/m', '', $envContent);
            }

            File::put($envFile, $envContent);
        }

        $installingPath = storage_path('app/installing');
        if ($installing) {
            try {
                if (!File::exists($installingPath)) {
                    File::put($installingPath, now()->toDateTimeString());
                }
            } catch (\Exception $e) {
                Log::warning('Failed to create installing flag file: ' . $e->getMessage());
            }
        } else {
            try {
                if (File::exists($installingPath)) {
                    File::delete($installingPath);
                }
            } catch (\Exception $e) {
                Log::warning('Failed to remove installing flag file: ' . $e->getMessage());
            }
        }
    }

    /**
     * Run preflight checks - create directories and verify permissions
     * MUST run before any session() calls
     */
    protected function runPreflightChecks(): array
    {
        $errors = [];
        $warnings = [];

        // Required directories
        $requiredDirs = [
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('framework/cache/data'),
            base_path('bootstrap/cache'),
        ];

        // Create directories if they don't exist
        foreach ($requiredDirs as $dir) {
            if (!is_dir($dir)) {
                try {
                    File::makeDirectory($dir, 0755, true);
                } catch (\Exception $e) {
                    $errors[] = "Cannot create directory: {$dir}. Error: " . $e->getMessage();
                }
            }
        }

        // Verify storage is writable
        if (!is_writable(storage_path())) {
            $errors[] = 'Storage directory is not writable. Please set permissions: chmod -R 755 storage (or 775 on shared hosting)';
        }

        // Verify bootstrap/cache is writable
        if (!is_writable(base_path('bootstrap/cache'))) {
            $errors[] = 'Bootstrap cache directory is not writable. Please set permissions: chmod -R 755 bootstrap/cache (or 775 on shared hosting)';
        }

        // Verify .env file is writable (or can be created)
        $envFile = base_path('.env');
        $envWritable = true;
        if (File::exists($envFile)) {
            $envWritable = is_writable($envFile);
        } else {
            // Check if .env.example exists and directory is writable
            $envDir = dirname($envFile);
            $envWritable = is_writable($envDir);
        }
        if (!$envWritable) {
            $errors[] = '.env file is not writable. Please set permissions: chmod 644 .env (or 664 on shared hosting)';
        }

        // Check if bootstrap/cache/*.php exists and can be deleted
        $bootstrapCacheFiles = glob(base_path('bootstrap/cache/*.php'));
        if (!empty($bootstrapCacheFiles)) {
            $canDelete = true;
            foreach ($bootstrapCacheFiles as $file) {
                if (!is_writable($file)) {
                    $canDelete = false;
                    break;
                }
            }
            if (!$canDelete) {
                $warnings[] = 'Some bootstrap cache files exist but cannot be deleted. This may cause issues if local paths are cached.';
            }
        }

        // Run preflight cleanup: delete bootstrap cache files
        $this->runPreflightCleanup();

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => 'Preflight checks failed: ' . implode(' ', $errors),
                'details' => $errors,
                'warnings' => $warnings
            ];
        }

        return [
            'success' => true,
            'message' => 'Preflight checks passed',
            'warnings' => $warnings
        ];
    }

    /**
     * Post-install hardening and production optimizations.
     */
    protected function runPostInstallHardening(): void
    {
        $warnings = [];
        // Reset previous warnings for a clean post-install status.
        session()->forget('install_warnings');

        // Ensure production-friendly defaults on shared hosting
        try {
            if ($this->environmentDetector->isSharedHostingLike()) {
                $this->setEnvValue('APP_ENV', 'production');
                $this->setEnvValue('APP_DEBUG', 'false');
                $this->setEnvValue('LOG_LEVEL', 'info');
            }
        } catch (\Exception $e) {
            $warnings[] = 'Unable to enforce production env defaults. Please set APP_ENV=production and APP_DEBUG=false manually.';
        }

        // Optimize caches for production
        try {
            Artisan::call('optimize');
        } catch (\Exception $e) {
            $warnings[] = 'Optimization failed. Please run: php artisan optimize';
        }

        // Ensure Vite build exists
        if (!File::exists(public_path('build/manifest.json'))) {
            $warnings[] = 'Frontend build not found. Please upload public/build (or run npm run build).';
        }

        // Storage symlink check (non-Windows)
        try {
            $link = public_path('storage');
            $target = storage_path('app/public');
            if (PHP_OS_FAMILY !== 'Windows' && File::exists($target) && !File::exists($link)) {
                @symlink($target, $link);
            }
            if (PHP_OS_FAMILY !== 'Windows' && File::exists($target) && !File::exists($link)) {
                $warnings[] = 'Storage symlink missing. Create it: php artisan storage:link';
            }
        } catch (\Exception $e) {
            $warnings[] = 'Storage symlink missing. Create it: php artisan storage:link';
        }

        foreach ($warnings as $warning) {
            $this->addInstallWarning($warning);
        }
    }

    /**
     * Add a warning message to the install session.
     */
    protected function addInstallWarning(string $message): void
    {
        $warnings = session()->get('install_warnings', []);
        $warnings[] = $message;
        session()->put('install_warnings', $warnings);
    }

    /**
     * Update a single env key in-place.
     */
    protected function setEnvValue(string $key, string $value, bool $quoted = false): void
    {
        $envFile = base_path('.env');
        if (!File::exists($envFile)) {
            return;
        }

        $envContent = File::get($envFile);
        $envContent = $this->setOrAddEnvKey($envContent, $key, $value, $quoted);
        File::put($envFile, $envContent);
    }

    /**
     * Preflight cleanup: safely delete bootstrap cache files
     */
    protected function runPreflightCleanup(): void
    {
        try {
            // Delete bootstrap/cache/*.php files (except .gitignore)
            $cacheDir = base_path('bootstrap/cache');
            if (is_dir($cacheDir)) {
                $files = glob($cacheDir . '/*.php');
                foreach ($files as $file) {
                    if (is_file($file) && is_writable($file)) {
                        @unlink($file);
                    }
                }
            }

            // Safely clear config/route/view caches (guard with try/catch)
            try {
                Artisan::call('config:clear');
            } catch (\Exception $e) {
                // Ignore - config cache might not exist
            }

            try {
                Artisan::call('route:clear');
            } catch (\Exception $e) {
                // Ignore - route cache might not exist
            }

            try {
                Artisan::call('view:clear');
            } catch (\Exception $e) {
                // Ignore - view cache might not exist
            }
        } catch (\Exception $e) {
            // Log but don't fail installation
            Log::warning('Preflight cleanup warning: ' . $e->getMessage());
        }
    }

    /**
     * Check document root configuration
     * Returns true if document root is correctly set to /public
     */
    protected function checkDocumentRoot(): array
    {
        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $publicPath = public_path();
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';

        // Check if we're accessing via public/index.php
        $isPublicIndex = str_contains($scriptName, '/public/index.php') ||
            str_ends_with($documentRoot, 'public') ||
            str_ends_with($documentRoot, 'public/');

        // Check if root index.php exists (fallback)
        $rootIndexExists = file_exists(base_path('index.php'));

        // Check if .htaccess exists in root
        $rootHtaccessExists = file_exists(base_path('.htaccess'));

        return [
            'document_root' => $documentRoot,
            'public_path' => $publicPath,
            'is_correct' => $isPublicIndex,
            'root_index_exists' => $rootIndexExists,
            'root_htaccess_exists' => $rootHtaccessExists,
            'script_name' => $scriptName,
            'can_proceed' => $isPublicIndex || ($rootIndexExists && $rootHtaccessExists),
            'warning' => !$isPublicIndex && ($rootIndexExists && $rootHtaccessExists) ?
                'Document root is not set to /public, but root .htaccess exists. This should work, but setting document root to /public is recommended.' : (!$isPublicIndex ? 'Document root should be set to /public folder for best compatibility.' : null),
        ];
    }

    /**
     * Check system requirements
     */
    protected function checkRequirements()
    {
        $requirements = [
            'php_version' => [
                'name' => 'PHP Version >= 8.2',
                'required' => '8.2',
                'current' => PHP_VERSION,
                'passed' => version_compare(PHP_VERSION, '8.2.0', '>=')
            ],
            'openssl' => [
                'name' => 'OpenSSL Extension',
                'required' => 'Enabled',
                'current' => extension_loaded('openssl') ? 'Enabled' : 'Disabled',
                'passed' => extension_loaded('openssl')
            ],
            'pdo' => [
                'name' => 'PDO Extension',
                'required' => 'Enabled',
                'current' => extension_loaded('pdo') ? 'Enabled' : 'Disabled',
                'passed' => extension_loaded('pdo')
            ],
            'mbstring' => [
                'name' => 'Mbstring Extension',
                'required' => 'Enabled',
                'current' => extension_loaded('mbstring') ? 'Enabled' : 'Disabled',
                'passed' => extension_loaded('mbstring')
            ],
            'tokenizer' => [
                'name' => 'Tokenizer Extension',
                'required' => 'Enabled',
                'current' => extension_loaded('tokenizer') ? 'Enabled' : 'Disabled',
                'passed' => extension_loaded('tokenizer')
            ],
            'xml' => [
                'name' => 'XML Extension',
                'required' => 'Enabled',
                'current' => extension_loaded('xml') ? 'Enabled' : 'Disabled',
                'passed' => extension_loaded('xml')
            ],
            'ctype' => [
                'name' => 'Ctype Extension',
                'required' => 'Enabled',
                'current' => extension_loaded('ctype') ? 'Enabled' : 'Disabled',
                'passed' => extension_loaded('ctype')
            ],
            'json' => [
                'name' => 'JSON Extension',
                'required' => 'Enabled',
                'current' => extension_loaded('json') ? 'Enabled' : 'Disabled',
                'passed' => extension_loaded('json')
            ],
            'fileinfo' => [
                'name' => 'Fileinfo Extension',
                'required' => 'Enabled',
                'current' => extension_loaded('fileinfo') ? 'Enabled' : 'Disabled',
                'passed' => extension_loaded('fileinfo')
            ],
            'gd' => [
                'name' => 'GD Extension',
                'required' => 'Enabled',
                'current' => extension_loaded('gd') ? 'Enabled' : 'Disabled',
                'passed' => extension_loaded('gd')
            ],
        ];

        return $requirements;
    }

    /**
     * Check directory permissions
     * Returns detailed permission status with cPanel-friendly instructions
     */
    protected function checkPermissions()
    {
        $storageWritable = is_writable(storage_path());
        $bootstrapCacheWritable = is_writable(base_path('bootstrap/cache'));

        $permissions = [
            'storage' => [
                'path' => storage_path(),
                'writable' => $storageWritable,
                'recommended' => '775 (or 755)',
                'cpanel_instructions' => 'File Manager → Right-click "storage" folder → Change Permissions → Set to 775',
            ],
            'bootstrap_cache' => [
                'path' => base_path('bootstrap/cache'),
                'writable' => $bootstrapCacheWritable,
                'recommended' => '775 (or 755)',
                'cpanel_instructions' => 'File Manager → Right-click "bootstrap/cache" folder → Change Permissions → Set to 775',
            ],
        ];

        return $permissions;
    }

    /**
     * Persist install payload for shared hosting session issues.
     */
    protected function persistInstallPayload(array $installData): void
    {
        $payloadPath = $this->getInstallPayloadPath();
        try {
            File::put($payloadPath, json_encode($installData, JSON_PRETTY_PRINT));
        } catch (\Exception $e) {
            Log::warning('Failed to persist install payload: ' . $e->getMessage());
        }
    }

    /**
     * Load persisted install payload (if sessions are unavailable).
     */
    protected function loadInstallPayload(): ?array
    {
        $payloadPath = $this->getInstallPayloadPath();
        if (!File::exists($payloadPath)) {
            return null;
        }

        try {
            $data = json_decode(File::get($payloadPath), true);
        } catch (\Exception $e) {
            Log::warning('Failed to read install payload: ' . $e->getMessage());
            return null;
        }

        if (!is_array($data)) {
            return null;
        }

        if (empty($data['db']) && !empty($data['install.db'])) {
            $data = [
                'db' => $data['install.db'] ?? [],
                'admin' => $data['install.admin'] ?? [],
                'app' => $data['install.app'] ?? [],
                'env' => $data['install.env'] ?? [],
            ];
        }

        if (empty($data['db']) || empty($data['app']) || empty($data['admin'])) {
            return null;
        }

        return $data;
    }

    /**
     * Apply pending .env content if it was previously saved due to permissions.
     */
    protected function applyPendingEnvIfPossible(): bool
    {
        $pendingPath = $this->getPendingEnvPath();
        $envFile = base_path('.env');

        if (!File::exists($pendingPath)) {
            return false;
        }

        if (File::exists($envFile) && is_writable($envFile)) {
            try {
                File::put($envFile, File::get($pendingPath));
                File::delete($pendingPath);
                return true;
            } catch (\Exception $e) {
                Log::warning('Failed to apply pending env: ' . $e->getMessage());
            }
        }

        return false;
    }

    /**
     * Update runtime configuration from install data.
     */
    protected function applyRuntimeConfig(array $installData): void
    {
        if (!empty($installData['app'])) {
            config([
                'app.name' => $installData['app']['name'] ?? config('app.name'),
                'app.url' => $installData['app']['url'] ?? config('app.url'),
            ]);
        }

        if (!empty($installData['db'])) {
            $db = $installData['db'];
            $connection = config('database.connections.mysql');
            $connection = array_merge($connection ?? [], [
                'driver' => 'mysql',
                'host' => $db['host'] ?? '127.0.0.1',
                'port' => $db['port'] ?? 3306,
                'database' => $db['database'] ?? '',
                'username' => $db['username'] ?? '',
                'password' => $db['password'] ?? '',
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
            ]);
            config([
                'database.default' => 'mysql',
                'database.connections.mysql' => $connection,
            ]);
            DB::purge('mysql');
        }
    }

    /**
     * Update .env file with configuration (robust version)
     */
    protected function updateEnvFile($installData): array
    {
        $envFile = base_path('.env');
        $envExample = base_path('.env.example');
        $result = ['written' => false, 'pending' => false];

        // Copy .env.example if .env doesn't exist
        if (!File::exists($envFile)) {
            if (File::exists($envExample)) {
                try {
                    File::copy($envExample, $envFile);
                } catch (\Exception $e) {
                    Log::warning('Failed to copy .env.example: ' . $e->getMessage());
                }
            } else {
                // Create minimal .env file
                try {
                    File::put($envFile, "APP_NAME=Laravel\nAPP_ENV=local\nAPP_KEY=\nAPP_DEBUG=true\nAPP_URL=http://localhost\n\nLOG_CHANNEL=stack\nLOG_LEVEL=debug\n\nDB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_PORT=3306\nDB_DATABASE=\nDB_USERNAME=\nDB_PASSWORD=\n\nCACHE_DRIVER=file\nSESSION_DRIVER=file\nQUEUE_CONNECTION=sync\n");
                } catch (\Exception $e) {
                    Log::warning('Failed to create .env: ' . $e->getMessage());
                }
            }
            if (File::exists($envFile)) {
                @chmod($envFile, 0644);
            }
        }

        $envContent = File::exists($envFile) ? File::get($envFile) : '';

        $forceProduction = (bool) ($installData['env']['force_production'] ?? true);
        $envContent = $this->setOrAddEnvKey($envContent, 'INSTALLER_FORCE_PRODUCTION', $forceProduction ? 'true' : 'false');
        $envContent = $this->setOrAddEnvKey($envContent, 'INSTALLING', 'true');

        // Get environment-specific defaults
        $envDefaults = $this->environmentDetector->getEnvDefaults($forceProduction);

        // Set or update environment-specific defaults
        foreach ($envDefaults as $key => $value) {
            $envContent = $this->setOrAddEnvKey($envContent, $key, $value);
        }

        // CRITICAL: Force SESSION_DRIVER=file during installation
        // This prevents database session errors before sessions table exists
        $envContent = $this->setOrAddEnvKey($envContent, 'SESSION_DRIVER', 'file');

        // CRITICAL: Force DB_CONNECTION=mysql (not sqlite)
        // This ensures MySQL is used instead of SQLite default
        $envContent = $this->setOrAddEnvKey($envContent, 'DB_CONNECTION', 'mysql');

        // Update database configuration
        $envContent = $this->setOrAddEnvKey($envContent, 'DB_HOST', $installData['db']['host']);
        $envContent = $this->setOrAddEnvKey($envContent, 'DB_PORT', $installData['db']['port']);
        $envContent = $this->setOrAddEnvKey($envContent, 'DB_DATABASE', $installData['db']['database']);
        $envContent = $this->setOrAddEnvKey($envContent, 'DB_USERNAME', $installData['db']['username']);
        $envContent = $this->setOrAddEnvKey($envContent, 'DB_PASSWORD', $installData['db']['password'] ?? '');

        // Disable Telescope for production (can be enabled manually if needed)
        $envContent = $this->setOrAddEnvKey($envContent, 'TELESCOPE_ENABLED', 'false');

        // Update app configuration
        $envContent = $this->setOrAddEnvKey($envContent, 'APP_NAME', $installData['app']['name'], true);
        $envContent = $this->setOrAddEnvKey($envContent, 'APP_URL', $installData['app']['url']);

        // Ensure APP_KEY exists (will be generated if empty)
        if (!preg_match('/^APP_KEY=/m', $envContent)) {
            $envContent .= "\nAPP_KEY=\n";
        }

        if (File::exists($envFile) && is_writable($envFile)) {
            File::put($envFile, $envContent);
            $result['written'] = true;

            // Generate application key if missing or empty
            if (preg_match('/^APP_KEY=\s*$/m', $envContent)) {
                try {
                    Artisan::call('key:generate', ['--force' => true]);
                } catch (\Exception $e) {
                    Log::warning('Key generation failed during install: ' . $e->getMessage());
                }
            }
        } else {
            $this->storePendingEnv($envContent);
            $result['pending'] = true;
        }

        // Delete bootstrap cache files BEFORE generating key (prevents local path leaks)
        $this->clearBootstrapCache();

        if ($result['written']) {
            // Generate app key
            try {
                Artisan::call('key:generate', ['--force' => true]);
            } catch (\Exception $e) {
                Log::warning('Key generation: ' . $e->getMessage());
            }
        }

        // Clear ALL caches to ensure .env is reloaded
        try {
            Artisan::call('config:clear');
        } catch (\Exception $e) {
            Log::warning('Config clear: ' . $e->getMessage());
        }

        try {
            Artisan::call('cache:clear');
        } catch (\Exception $e) {
            Log::warning('Cache clear: ' . $e->getMessage());
        }

        try {
            Artisan::call('route:clear');
        } catch (\Exception $e) {
            Log::warning('Route clear: ' . $e->getMessage());
        }

        try {
            Artisan::call('view:clear');
        } catch (\Exception $e) {
            Log::warning('View clear: ' . $e->getMessage());
        }

        return $result;
    }

    protected function storePendingEnv(string $envContent): void
    {
        $pendingPath = $this->getPendingEnvPath();
        try {
            File::put($pendingPath, $envContent);
        } catch (\Exception $e) {
            Log::warning('Failed to store pending env: ' . $e->getMessage());
        }
    }

    /**
     * Set or add an environment key in .env content
     */
    protected function setOrAddEnvKey(string $envContent, string $key, string $value, bool $quoted = false): string
    {
        $escapedValue = $quoted ? '"' . addslashes($value) . '"' : $value;

        // Check if key exists
        if (preg_match('/^' . preg_quote($key, '/') . '=.*$/m', $envContent)) {
            // Update existing key
            $envContent = preg_replace(
                '/^' . preg_quote($key, '/') . '=.*$/m',
                $key . '=' . $escapedValue,
                $envContent
            );
        } else {
            // Add new key at the end
            $envContent .= "\n" . $key . '=' . $escapedValue;
        }

        return $envContent;
    }

    protected function getInstallPayloadPath(): string
    {
        return storage_path('app/install_payload.json');
    }

    protected function getPendingEnvPath(): string
    {
        return storage_path('app/pending_env.txt');
    }

    /**
     * Clear bootstrap cache files (delete *.php files)
     */
    protected function clearBootstrapCache()
    {
        $cacheDir = base_path('bootstrap/cache');
        $files = glob($cacheDir . '/*.php');

        foreach ($files as $file) {
            if (is_file($file) && is_writable($file)) {
                @unlink($file);
            }
        }
    }

    /**
     * Test database connection using install data
     */
    protected function testDatabaseConnection($dbData)
    {
        $connection = [
            'driver' => 'mysql',
            'host' => $dbData['host'],
            'port' => $dbData['port'],
            'database' => $dbData['database'],
            'username' => $dbData['username'],
            'password' => $dbData['password'] ?? '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ];

        // Test connection
        config(['database.connections.test' => $connection]);
        DB::connection('test')->getPdo();
    }

    /**
     * Check if shell commands can be run
     */
    protected function canRunShellCommands(): bool
    {
        // Check if exec, proc_open, or shell_exec are disabled
        $disabledFunctions = explode(',', ini_get('disable_functions'));
        $disabledFunctions = array_map('trim', $disabledFunctions);

        $requiredFunctions = ['exec', 'proc_open', 'shell_exec'];
        foreach ($requiredFunctions as $func) {
            if (in_array($func, $disabledFunctions)) {
                return false;
            }
            if (!function_exists($func)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if a binary is available
     */
    protected function hasBinary(string $binary): bool
    {
        if (!$this->canRunShellCommands()) {
            return false;
        }

        try {
            $command = $binary . ' --version 2>&1';
            $output = [];
            $returnCode = 0;

            @exec($command, $output, $returnCode);

            return $returnCode === 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Install Composer dependencies
     */
    protected function installDependencies()
    {
        if (!$this->canRunShellCommands() || !$this->hasBinary('composer')) {
            throw new \Exception('Composer is not available. Please upload the vendor/ folder manually.');
        }

        $command = 'composer install --no-dev --optimize-autoloader --no-interaction --quiet --ignore-platform-reqs';
        $output = [];
        $returnCode = 0;
        $error = '';

        $descriptorspec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = @proc_open($command, $descriptorspec, $pipes, base_path());

        if (is_resource($process)) {
            fclose($pipes[0]);
            $output = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $error = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $returnCode = proc_close($process);
        } else {
            // Fallback to exec
            @exec($command . ' 2>&1', $output, $returnCode);
        }

        if ($returnCode !== 0) {
            $errorMsg = $error ?: (is_array($output) ? implode("\n", $output) : (string)$output);
            throw new \Exception('Composer install failed: ' . $errorMsg);
        }
    }

    /**
     * Build frontend assets
     */
    protected function buildAssets()
    {
        if (!$this->canRunShellCommands() || !$this->hasBinary('npm')) {
            throw new \Exception('NPM is not available. Please upload the public/build folder manually.');
        }

        // Check if node_modules exists, if not, install first
        if (!File::exists(base_path('node_modules'))) {
            $command = 'npm install --silent';
            $output = [];
            $returnCode = 0;
            $error = '';

            $descriptorspec = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $process = @proc_open($command, $descriptorspec, $pipes, base_path());

            if (is_resource($process)) {
                fclose($pipes[0]);
                $output = stream_get_contents($pipes[1]);
                fclose($pipes[1]);
                $error = stream_get_contents($pipes[2]);
                fclose($pipes[2]);
                $returnCode = proc_close($process);
            } else {
                @exec($command . ' 2>&1', $output, $returnCode);
            }

            if ($returnCode !== 0) {
                $errorMsg = $error ?: (is_array($output) ? implode("\n", $output) : (string)$output);
                throw new \Exception('npm install failed: ' . $errorMsg);
            }
        }

        // Build assets
        $command = 'npm run build';
        $output = [];
        $returnCode = 0;
        $error = '';

        $descriptorspec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = @proc_open($command, $descriptorspec, $pipes, base_path());

        if (is_resource($process)) {
            fclose($pipes[0]);
            $output = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $error = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $returnCode = proc_close($process);
        } else {
            @exec($command . ' 2>&1', $output, $returnCode);
        }

        if ($returnCode !== 0) {
            $errorMsg = $error ?: (is_array($output) ? implode("\n", $output) : (string)$output);
            throw new \Exception('npm build failed: ' . $errorMsg);
        }
    }

    /**
     * Run database migrations
     * CRITICAL: Only installer can run migrations - this method is protected
     */
    protected function runMigrations()
    {
        // Verify we're in installer context
        $isInstalling = env('INSTALLING', 'false') === 'true';
        if ($this->isInstalled() && !$isInstalling) {
            throw new \Exception('Migrations can only be run during installation');
        }

        Artisan::call('migrate', ['--force' => true]);
    }

    /**
     * Seed database and create admin user
     * CRITICAL: Only installer can run seeders - this method is protected
     */
    protected function seedDatabase($adminData)
    {
        // Verify we're in installer context
        $isInstalling = env('INSTALLING', 'false') === 'true';
        if ($this->isInstalled() && !$isInstalling) {
            throw new \Exception('Seeders can only be run during installation');
        }
        // Run RolePermissionSeeder first
        Artisan::call('db:seed', [
            '--class' => 'RolePermissionSeeder',
            '--force' => true
        ]);

        // Update admin user with provided credentials
        $admin = User::where('email', 'admin@pms.com')->first();
        if ($admin) {
            $admin->update([
                'name' => $adminData['name'],
                'email' => $adminData['email'],
                'password' => Hash::make($adminData['password']),
            ]);
        } else {
            // Create admin user if doesn't exist
            $admin = User::create([
                'name' => $adminData['name'],
                'email' => $adminData['email'],
                'password' => Hash::make($adminData['password']),
                'email_verified_at' => now(),
            ]);

            $superAdminRole = Role::where('name', 'Super Admin')->first();
            if ($superAdminRole) {
                $admin->assignRole($superAdminRole);
            }
        }

        // Run other seeders
        try {
            Artisan::call('db:seed', [
                '--class' => 'LanguageSeeder',
                '--force' => true
            ]);
        } catch (\Exception $e) {
            // LanguageSeeder might not exist, continue
        }

        try {
            Artisan::call('db:seed', [
                '--class' => 'MenuSeeder',
                '--force' => true
            ]);
        } catch (\Exception $e) {
            // MenuSeeder might not exist, continue
        }

        // After DB is confirmed working, run optimize:clear
        try {
            Artisan::call('optimize:clear');
        } catch (\Exception $e) {
            // If optimize:clear fails, continue (might be cache driver issue)
            Log::warning('optimize:clear failed after seeding: ' . $e->getMessage());
        }
    }

    /**
     * Validate menus and disable dead links
     * IMPORTANT: Prevents sidebar showing links that will 404 (missing route or module disabled)
     * Automatically disables those menu items (is_active = 0)
     */
    protected function validateMenusAndDisableDeadLinks(): array
    {
        $disabled = [];
        $checked = 0;

        if (!app()->bound('db')) {
            return [
                'ok' => true,
                'message' => 'Menu validation skipped (database not ready)',
                'checked' => 0,
                'disabled' => [],
            ];
        }

        try {
            if (!Schema::hasTable('menus')) {
                return [
                    'ok' => true,
                    'message' => 'Menu validation skipped (menus table missing)',
                    'checked' => 0,
                    'disabled' => [],
                ];
            }
        } catch (\Throwable $e) {
            return [
                'ok' => true,
                'message' => 'Menu validation skipped (unable to access schema)',
                'checked' => 0,
                'disabled' => [],
            ];
        }

        // Route prefix to module mapping
        $routePrefixToModule = [
            'admin.ecommerce.' => 'Ecommerce',
            'customer.' => 'Ecommerce',
            'superadmin.' => 'MultiStore',
            'store.' => 'MultiStore',
        ];

        try {
            $menus = Menu::query()
                ->whereNotNull('route')
                ->where('route', '!=', '')
                ->get();

            foreach ($menus as $menu) {
                $checked++;
                $routeName = trim((string) $menu->route);

                // Skip URL paths (not route names) - if it contains / but not . it's likely a URL
                if (str_contains($routeName, '/') && !str_contains($routeName, '.')) {
                    continue;
                }

                // Check if route requires a specific module
                $requiredModule = null;
                foreach ($routePrefixToModule as $prefix => $moduleName) {
                    if (str_starts_with($routeName, $prefix)) {
                        $requiredModule = $moduleName;
                        break;
                    }
                }

                // Check module status if required
                $moduleOk = true;
                if ($requiredModule) {
                    // Use helper function that handles both Nwidart and DB modules
                    $moduleOk = ModuleHelper\moduleEnabled($requiredModule);
                }

                // Check if route exists
                $routeOk = \Illuminate\Support\Facades\Route::has($routeName);

                // If route doesn't exist or module is disabled, disable the menu item
                if (!$routeOk || !$moduleOk) {
                    $menu->is_active = 0;
                    $menu->save();

                    $disabled[] = [
                        'menu_id' => $menu->id,
                        'name' => $menu->name ?? null,
                        'route' => $routeName,
                        'reason' => trim((!$moduleOk ? 'module disabled/missing' : '') . ' ' . (!$routeOk ? 'route missing' : '')),
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Menu validation error: ' . $e->getMessage());
            // Return partial results even if there's an error
        }

        return [
            'ok' => true,
            'message' => 'Menu validation completed',
            'checked' => $checked,
            'disabled' => $disabled,
        ];
    }

    /**
     * Create installation lock file and set environment flags
     * Uses database settings table as single source of truth
     */
    protected function createInstallLock()
    {
        try {
            // Set installation status in database (single source of truth)
            Setting::set('app.installed', 'true', 'app', 'Application installation status');
        } catch (\Exception $e) {
            Log::warning('Failed to set installation status in database: ' . $e->getMessage());
        }

        // Also create file lock for backward compatibility
        File::put($this->installPath, now()->toDateTimeString());

        // Update .env to remove INSTALLING flag
        $envFile = base_path('.env');
        if (File::exists($envFile)) {
            $envContent = File::get($envFile);

            // Remove INSTALLING flag if exists
            $envContent = preg_replace('/^INSTALLING=.*\n?/m', '', $envContent);

            File::put($envFile, $envContent);
        }

        $installingPath = storage_path('app/installing');
        if (File::exists($installingPath)) {
            File::delete($installingPath);
        }
    }

    /**
     * Ensure sessions table exists
     * Sessions table may already exist from users migration, so we just verify it exists
     */
    protected function ensureSessionsTable(): bool
    {
        try {
            // Check if sessions table exists
            if (!Schema::hasTable('sessions')) {
                // Sessions table doesn't exist - create it directly (no migration file needed)
                Schema::create('sessions', function (Blueprint $table) {
                    $table->string('id')->primary();
                    $table->foreignId('user_id')->nullable()->index();
                    $table->string('ip_address', 45)->nullable();
                    $table->text('user_agent')->nullable();
                    $table->longText('payload');
                    $table->integer('last_activity')->index();
                });
            }
            // If table already exists, that's fine - it was created by users migration
            return true;
        } catch (\Exception $e) {
            Log::warning('Sessions table verification: ' . $e->getMessage());
            // Continue - sessions table might already exist from users migration
            return false;
        }
    }

    /**
     * Switch session driver from file to database
     * CRITICAL: Only called after sessions table is confirmed to exist
     */
    protected function switchSessionDriver(): bool
    {
        try {
            // Only switch if sessions table exists
            try {
                if (!Schema::hasTable('sessions')) {
                    $this->addInstallWarning('Sessions table not found. Session driver will remain as file.');
                    return false;
                }
            } catch (\Exception $e) {
                $this->addInstallWarning('Unable to verify sessions table. Session driver will remain as file.');
                return false;
            }

            $envFile = base_path('.env');
            if (File::exists($envFile)) {
                $envContent = File::get($envFile);

                // Update SESSION_DRIVER to database
                if (preg_match('/^SESSION_DRIVER=.*$/m', $envContent)) {
                    $envContent = preg_replace('/^SESSION_DRIVER=.*$/m', 'SESSION_DRIVER=database', $envContent);
                } else {
                    $envContent .= "\nSESSION_DRIVER=database\n";
                }

                File::put($envFile, $envContent);

                // Clear config cache
                Artisan::call('config:clear');
            }
            return true;
        } catch (\Exception $e) {
            Log::warning('Session driver switch: ' . $e->getMessage());
            $this->addInstallWarning('Unable to switch session driver to database. Session driver will remain as file.');
            return false;
        }
    }

    /**
     * Enable required modules after installation
     * CRITICAL: Only installer can enable modules - this method is protected
     * CRITICAL: Only uses app/Modules as module source
     */
    protected function enableRequiredModules()
    {
        // Verify we're in installer context
        $isInstalling = env('INSTALLING', 'false') === 'true'
            || File::exists(storage_path('app/installing'));
        if ($this->isInstalled() && !$isInstalling) {
            Log::warning('Module enabling skipped: not in installer context.');
            return;
        }

        try {
            // CRITICAL: Use ModuleRecord (database model) instead of Module facade
            // CRITICAL: Only use app/Modules as module source
            $ecommercePath = base_path('app/Modules/Ecommerce');

            // First check if module is already registered in database
            $ecommerceModule = ModuleRecord::where('alias', 'ecommerce')->first();

            // If not registered, try to find it in app/Modules/Ecommerce
            if (!$ecommerceModule) {
                $moduleJsonPath = $ecommercePath . '/module.json';
                if (File::exists($moduleJsonPath)) {
                    try {
                        $moduleData = json_decode(File::get($moduleJsonPath), true);
                        if ($moduleData) {
                            // Register Ecommerce module in database
                            $ecommerceModule = ModuleRecord::updateOrCreate(
                                ['alias' => 'ecommerce'],
                                [
                                    'name' => $moduleData['name'] ?? 'Ecommerce',
                                    'version' => $moduleData['version'] ?? '1.0.0',
                                    'description' => $moduleData['description'] ?? 'Ecommerce module',
                                    'is_enabled' => true,
                                    'path' => $ecommercePath,
                                    'metadata' => $moduleData,
                                ]
                            );
                        }
                    } catch (\Exception $e) {
                        Log::warning('Failed to read Ecommerce module.json: ' . $e->getMessage());
                    }
                }
            }

            // Enable if found
            if ($ecommerceModule) {
                $ecommerceModule->update(['is_enabled' => true]);
                Log::info('Ecommerce module enabled');
            } else {
                Log::warning('Ecommerce module not found in app/Modules/Ecommerce');
            }

            // Enable MultiStore module if it exists and was purchased
            $multistoreModule = ModuleRecord::where('alias', 'multistore')
                ->orWhere('alias', 'multi-store')
                ->first();
            if ($multistoreModule) {
                $multistoreModule->update(['is_enabled' => true]);
                Log::info('MultiStore module enabled');
            }

            // Try to enable via Nwidart if available (for nwidart/laravel-modules package)
            try {
                if (class_exists(NwModule::class)) {
                    // Try to enable via Nwidart commands
                    try {
                        Artisan::call('module:enable', ['module' => 'Ecommerce']);
                        Log::info('Ecommerce module enabled via Nwidart');
                    } catch (\Exception $e) {
                        // Module might not be registered with Nwidart - that's OK
                    }

                    // Run module migrations if nWidart modules are available
                    Artisan::call('module:migrate', ['--force' => true, '--all' => true]);
                    Log::info('Module migrations completed');
                }
            } catch (\Throwable $e) {
                // nWidart modules might not be available - that's OK
                Log::info('Nwidart module operations skipped: ' . $e->getMessage());
            }

            // Discover and register module permissions after enabling modules
            try {
                $permissionService = app(\App\Services\PermissionService::class);
                $discoveredPermissions = $permissionService->discoverModulePermissions();
                Log::info('Module permissions discovered and registered', [
                    'count' => count($discoveredPermissions)
                ]);
            } catch (\Exception $e) {
                Log::warning('Failed to discover module permissions: ' . $e->getMessage());
                // Continue installation even if permission discovery fails
            }
        } catch (\Throwable $e) {
            Log::warning('Module enabling: ' . $e->getMessage());
            // Continue installation even if module enabling fails
        }
    }

    /**
     * Ensure Ecommerce module migrations are applied before seeding.
     */
    protected function ensureEcommerceMigrations(): void
    {
        $this->ensureProductMigrations();

        try {
            if (!Schema::hasTable('categories') && Schema::hasTable('ecommerce_banners')) {
                Schema::drop('ecommerce_banners');
                Log::warning('Dropped ecommerce_banners to allow migration after categories table is created.');
            }
        } catch (\Exception $e) {
            Log::warning('Ecommerce banner cleanup skipped: ' . $e->getMessage());
        }

        try {
            if (Schema::hasTable('ecommerce_settings')) {
                return;
            }
        } catch (\Exception $e) {
            // If schema check fails, still try to migrate.
        }

        $paths = [
            base_path('app/Modules/Ecommerce/Database/Migrations'),
            base_path('Modules/Ecommerce/Database/Migrations'),
        ];

        foreach ($paths as $path) {
            if (!File::isDirectory($path)) {
                continue;
            }

            $relativePath = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $path);
            try {
                Artisan::call('migrate', [
                    '--path' => $relativePath,
                    '--force' => true,
                ]);
            } catch (\Exception $e) {
                Log::warning('Ecommerce migrate failed for path ' . $relativePath . ': ' . $e->getMessage());
            }
        }

        try {
            if (!Schema::hasTable('ecommerce_settings')) {
                $this->addInstallWarning('Ecommerce tables were not created. If you use Ecommerce, run module migrations manually.');
            }
        } catch (\Exception $e) {
            Log::warning('Ecommerce migration verification failed: ' . $e->getMessage());
        }
    }

    /**
     * Ensure core migrations are applied (permissions, roles, users, etc.).
     */
    protected function ensureCoreMigrations(): void
    {
        try {
            if (Schema::hasTable('permissions')) {
                return;
            }
        } catch (\Exception $e) {
            // If schema check fails, still try to migrate.
        }

        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (\Exception $e) {
            Log::warning('Core migrate failed: ' . $e->getMessage());
        }

        try {
            if (!Schema::hasTable('permissions')) {
                $this->addInstallWarning('Core tables were not created. Please run php artisan migrate manually.');
            }
        } catch (\Exception $e) {
            Log::warning('Core migration verification failed: ' . $e->getMessage());
        }
    }

    /**
     * Ensure ProductManagement module migrations are applied (categories table).
     */
    protected function ensureProductMigrations(): void
    {
        try {
            if (Schema::hasTable('categories')) {
                return;
            }
        } catch (\Exception $e) {
            // If schema check fails, still try to migrate.
        }

        $paths = [
            base_path('app/Modules/ProductManagement/Database/Migrations'),
            base_path('Modules/ProductManagement/Database/Migrations'),
        ];

        foreach ($paths as $path) {
            if (!File::isDirectory($path)) {
                continue;
            }

            $relativePath = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $path);
            try {
                Artisan::call('migrate', [
                    '--path' => $relativePath,
                    '--force' => true,
                ]);
            } catch (\Exception $e) {
                Log::warning('ProductManagement migrate failed for path ' . $relativePath . ': ' . $e->getMessage());
            }
        }

        try {
            if (!Schema::hasTable('categories')) {
                $this->addInstallWarning('Product categories table missing. If Ecommerce banners fail, run product module migrations manually.');
            }
        } catch (\Exception $e) {
            Log::warning('Product migration verification failed: ' . $e->getMessage());
        }
    }
}
