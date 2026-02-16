<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstallController;

// Simple bootstrap test route (bypasses all middleware)
Route::get('/test-bootstrap', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'Bootstrap successful',
        'php_version' => PHP_VERSION,
        'laravel_version' => app()->version(),
        'installed_file_exists' => file_exists(storage_path('app/installed')),
        'db_bound' => app()->bound('db'),
    ]);
});

// Public storage file fallback (for hosts without storage symlink)
Route::get('/storage-file/{path}', function (string $path) {
    if (str_contains($path, '..')) {
        abort(404);
    }

    $path = ltrim($path, '/');
    if (!Storage::disk('public')->exists($path)) {
        abort(404);
    }

    return response()->file(Storage::disk('public')->path($path));
})->where('path', '.*')->name('storage.file');

// Installation routes (must be before other routes)
Route::prefix('install')->name('install.')->group(function () {
    Route::get('/', [InstallController::class, 'checkInstallation'])->name('check');
    Route::get('/welcome', [InstallController::class, 'welcome'])->name('welcome');
    Route::get('/diagnostics', [InstallController::class, 'diagnostics'])->name('diagnostics');
    Route::get('/database', [InstallController::class, 'database'])->name('database');
    Route::post('/test-database', [InstallController::class, 'testDatabase'])->name('test-database');
    Route::post('/install', [InstallController::class, 'install'])->name('install');
    Route::post('/execute-step', [InstallController::class, 'executeStep'])->name('execute-step');
    Route::get('/complete', [InstallController::class, 'complete'])->name('complete');
});

// Root route - Check installation first, then show eCommerce storefront
// NOTE: CheckInstallation middleware will handle redirect to installer if not installed
Route::get('/', function (Illuminate\Http\Request $request) {
    // Only proceed if installed (middleware already checked, but double-check to be safe)
    $isInstalled = false;
    try {
        $isInstalled = \App\Models\Setting::isInstalled();
    } catch (\Exception $e) {
        // Database not accessible - fallback to file check
        $installPath = storage_path('app/installed');
        $isInstalled = \Illuminate\Support\Facades\File::exists($installPath);
    }
    
    if (!$isInstalled) {
        return redirect()->route('install.welcome');
    }
    
    // Check if Ecommerce module is enabled
    try {
        $ecommerceModule = \App\Models\Module::where('alias', 'ecommerce')->where('is_enabled', true)->first();
        if ($ecommerceModule) {
            return app(\App\Modules\Ecommerce\Http\Controllers\Storefront\StorefrontController::class)->index($request);
        }
    } catch (\Exception $e) {
        // Module check failed - continue to dashboard
    }
    
    // Fallback to dashboard if ecommerce not enabled
    return redirect()->route('dashboard');
})->name('home');

Route::middleware(['auth', 'verified', 'installed'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::put('/password', [\App\Http\Controllers\Auth\PasswordController::class, 'update'])->name('password.update');
});

// PWA Manifest Route
Route::get('/manifest.json', function () {
    // Check if PWA is enabled
    $pwaEnabled = \App\Models\Setting::get('pwa_enabled', '1');
    if ($pwaEnabled === '0') {
        return response()->json(['error' => 'PWA is disabled'], 404);
    }

    // Get PWA settings from database, with fallbacks
    $pwaName = \App\Models\Setting::get('pwa_name', \App\Models\Setting::get('company_name', config('app.name', 'Pharmacy Management System')));
    $pwaShortName = \App\Models\Setting::get('pwa_short_name', substr($pwaName, 0, 12));
    $pwaDescription = \App\Models\Setting::get('pwa_description', 'Pharmacy Management System');
    $pwaThemeColor = \App\Models\Setting::get('pwa_theme_color', '#9C27B0');
    $pwaBackgroundColor = \App\Models\Setting::get('pwa_background_color', '#ffffff');
    $pwaDisplay = \App\Models\Setting::get('pwa_display', 'standalone');
    $pwaOrientation = \App\Models\Setting::get('pwa_orientation', 'portrait');
    $pwaStartUrl = \App\Models\Setting::get('pwa_start_url', '/');

    $favicon = \App\Models\Setting::get('favicon');
    $logo = \App\Models\Setting::get('company_logo');

    $icons = [];
    $faviconUrl = \App\Helpers\AssetHelper::publicStorageUrl($favicon);
    if ($faviconUrl) {
        $icons[] = [
            'src' => $faviconUrl,
            'sizes' => '192x192',
            'type' => 'image/png',
            'purpose' => 'any maskable'
        ];
    }
    $logoUrl = \App\Helpers\AssetHelper::publicStorageUrl($logo);
    if ($logoUrl) {
        $icons[] = [
            'src' => $logoUrl,
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'any maskable'
        ];
    }

    // Default icon if none set
    if (empty($icons)) {
        // Try to use company logo as fallback
        if ($logoUrl) {
            $icons[] = [
                'src' => $logoUrl,
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any maskable'
            ];
        } else {
            // Final fallback - use existing default image
            $icons[] = [
                'src' => asset('images/products/default-medicine.png'),
                'sizes' => '192x192',
                'type' => 'image/png'
            ];
        }
    }

    $manifest = [
        'name' => $pwaName,
        'short_name' => $pwaShortName,
        'description' => $pwaDescription,
        'start_url' => $pwaStartUrl,
        'display' => $pwaDisplay,
        'background_color' => $pwaBackgroundColor,
        'theme_color' => $pwaThemeColor,
        'orientation' => $pwaOrientation,
        'icons' => $icons,
        'scope' => '/',
        'categories' => ['business', 'productivity'],
        'prefer_related_applications' => false
    ];

    return response()->json($manifest)
        ->header('Content-Type', 'application/json')
        ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
})->name('manifest.json');

// Service Worker Route - Safe fallback if file doesn't exist
Route::get('/service-worker.js', function () {
    $serviceWorkerPath = public_path('service-worker.js');
    
    if (is_file($serviceWorkerPath) && is_readable($serviceWorkerPath)) {
        $content = file_get_contents($serviceWorkerPath);
        if ($content !== false) {
            return response($content)->header('Content-Type', 'application/javascript');
        }
    }
    
    // File doesn't exist or can't be read - return 204 No Content
    // This prevents fatal errors and allows the app to continue
    return response('', 204)->header('Content-Type', 'application/javascript');
});

// Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('login', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store']);
    
    // Default PMS store login (alias for main login)
    Route::get('admin/login', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'create'])->name('admin.login');
    Route::post('admin/login', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store']);
    
    // Password Reset Routes
    Route::get('forgot-password', [\App\Http\Controllers\Auth\PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [\App\Http\Controllers\Auth\PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('reset-password/{token}', [\App\Http\Controllers\Auth\NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [\App\Http\Controllers\Auth\NewPasswordController::class, 'store'])->name('password.store');
    
    Route::get('register', [\App\Http\Controllers\Auth\RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [\App\Http\Controllers\Auth\RegisteredUserController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'destroy'])->name('logout');
    
    // Email Verification Routes
    Route::get('email/verify', [\App\Http\Controllers\Auth\EmailVerificationPromptController::class, '__invoke'])
        ->name('verification.notice');
    
    Route::get('email/verify/{id}/{hash}', [\App\Http\Controllers\Auth\VerifyEmailController::class, '__invoke'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    
    Route::post('email/verification-notification', [\App\Http\Controllers\Auth\EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

// Language switching route (public - available for both authenticated and guest users)
Route::middleware(['web'])->group(function () {
    Route::post('language/switch', [\App\Modules\Language\Http\Controllers\LanguageController::class, 'switchLanguage'])->name('language.switch');
});

// Cash Store routes
Route::middleware(['auth', 'installed', 'permission:settings.view'])->prefix('admin/cash-store')->name('admin.cash-store.')->group(function () {
    Route::get('balances', [\App\Http\Controllers\CashStoreController::class, 'balances'])->name('balances');
    Route::get('/', [\App\Http\Controllers\CashStoreController::class, 'index'])->name('index');
    Route::post('top-up', [\App\Http\Controllers\CashStoreController::class, 'topUp'])->name('top-up');
    Route::post('transfer', [\App\Http\Controllers\CashStoreController::class, 'transfer'])->name('transfer');
});


// Profit and Loss routes
Route::middleware(['auth', 'installed', 'permission:reports.view'])->prefix('admin/profit-loss')->name('admin.profit-loss.')->group(function () {
    Route::get('/', [\App\Http\Controllers\ProfitLossController::class, 'index'])->name('index');
    Route::get('data', [\App\Http\Controllers\ProfitLossController::class, 'dashboardData'])->name('data');
});

// Admin routes
Route::middleware(['auth', 'installed'])->prefix('admin')->name('admin.')->group(function () {
    // Payment Methods
    Route::middleware('permission:settings.manage')->group(function () {
        Route::resource('payment-methods', \App\Http\Controllers\Admin\PaymentMethodController::class);
    });
    
    // Menu Management
    Route::middleware('permission:settings.manage')->group(function () {
        Route::resource('menus', \App\Http\Controllers\Admin\MenuController::class);
        Route::post('menus/update-order', [\App\Http\Controllers\Admin\MenuController::class, 'updateOrder'])->name('menus.update-order');
    });

    // Language Management
    Route::middleware('permission:settings.view')->group(function () {
        Route::resource('languages', \App\Http\Controllers\Admin\LanguageController::class);
        Route::post('languages/{language}/translations', [\App\Http\Controllers\Admin\LanguageController::class, 'storeTranslation'])->name('languages.translations.store');
        Route::put('languages/{language}/translations/{translation}', [\App\Http\Controllers\Admin\LanguageController::class, 'updateTranslation'])->name('languages.translations.update');
        Route::put('languages/{language}/translations', [\App\Http\Controllers\Admin\LanguageController::class, 'updateTranslations'])->name('languages.translations.update-all');
        Route::post('languages/extract-keys', [\App\Http\Controllers\Admin\LanguageController::class, 'extractKeys'])->name('languages.extract-keys');
        Route::post('languages/{language}/clear-cache', [\App\Http\Controllers\Admin\LanguageController::class, 'clearCache'])->name('languages.clear-cache');
        Route::post('translations/clear-all-cache', [\App\Http\Controllers\Admin\LanguageController::class, 'clearAllCache'])->name('translations.clear-all-cache');
        Route::delete('translations/{translation}', [\App\Http\Controllers\Admin\LanguageController::class, 'deleteTranslation'])->name('translations.destroy');
    });

    // Settings
    Route::get('settings', [\App\Modules\Settings\Http\Controllers\SettingsController::class, 'index'])->name('settings.index')->middleware('permission:settings.view');
    Route::post('settings', [\App\Modules\Settings\Http\Controllers\SettingsController::class, 'update'])->name('settings.update')->middleware('permission:settings.manage');
    // Note: Theme toggle route is handled by Settings module routes (admin.settings.theme.toggle)
    
    // Markup Management
    Route::middleware('permission:products.edit')->prefix('markup')->name('markup.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\MarkupController::class, 'index'])->name('index');
        Route::post('/product/{product}', [\App\Http\Controllers\Admin\MarkupController::class, 'updateProductMarkup'])->name('product.update');
        Route::post('/apply-all', [\App\Http\Controllers\Admin\MarkupController::class, 'applyToAll'])->name('apply-all');
    });

    // Module Management
    Route::middleware('permission:settings.manage')->prefix('modules')->name('modules.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\ModuleController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\ModuleController::class, 'store'])->name('store');
        Route::patch('/{module}/toggle-status', [\App\Http\Controllers\Admin\ModuleController::class, 'toggleStatus'])->name('toggle-status');
        Route::delete('/{module}', [\App\Http\Controllers\Admin\ModuleController::class, 'destroy'])->name('destroy');
    });
});
