<?php

use Illuminate\Support\Facades\Route;
use Modules\MultiStore\Http\Controllers\SuperadminDashboardController;
use Modules\MultiStore\Http\Controllers\StoreController;
use Modules\MultiStore\Http\Controllers\StoreSwitchController;
use Modules\MultiStore\Http\Controllers\StoreAuthController;
use Modules\MultiStore\Http\Controllers\SuperadminAuthController;

// ============================================
// SUPERADMIN ROUTES (Network Control Hub)
// ============================================

// Superadmin Authentication
Route::middleware(['web'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('login', [SuperadminAuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [SuperadminAuthController::class, 'login'])->name('login.post');
        Route::match(['get', 'post'], 'logout', [SuperadminAuthController::class, 'logout'])->name('logout');
    });

// Superadmin Dashboard & Management (Protected)
Route::middleware(['web', 'auth', \Modules\MultiStore\Http\Middleware\SuperadminAccess::class])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        // Dashboard
        Route::get('dashboard', [SuperadminDashboardController::class, 'index'])->name('dashboard');
        Route::post('clear-store', [SuperadminDashboardController::class, 'clearStoreContext'])->name('clear-store');
        
        // Store Management
        Route::get('stores', [SuperadminDashboardController::class, 'stores'])->name('stores.index');
        Route::get('stores/deleted', [SuperadminDashboardController::class, 'deletedStores'])->name('stores.deleted');
        Route::get('stores/create', [SuperadminDashboardController::class, 'createStore'])->name('stores.create');
        Route::post('stores', [SuperadminDashboardController::class, 'store'])->name('stores.store');
        Route::get('stores/{store}/settings', [SuperadminDashboardController::class, 'storeSettings'])->name('stores.settings');
        Route::post('stores/{store}/settings', [SuperadminDashboardController::class, 'updateStoreSettings'])->name('stores.settings.update');
        // Aliases for legacy CRUD route names
        Route::get('stores/{store}/edit', [SuperadminDashboardController::class, 'storeSettings'])->name('stores.edit');
        Route::put('stores/{store}', [SuperadminDashboardController::class, 'updateStoreSettings'])->name('stores.update');
        Route::post('stores/{store}/toggle-status', [SuperadminDashboardController::class, 'toggleStoreStatus'])->name('stores.toggle-status');
        Route::delete('stores/{store}', [SuperadminDashboardController::class, 'deleteStore'])->name('stores.delete');
        Route::post('stores/{id}/restore', [SuperadminDashboardController::class, 'restoreStore'])->name('stores.restore');
        Route::delete('stores/{id}/force', [SuperadminDashboardController::class, 'forceDeleteStore'])->name('stores.force-delete');
        Route::get('stores/{store}/assign-managers', [SuperadminDashboardController::class, 'assignManagers'])->name('stores.assign-managers');
        Route::post('stores/{store}/assign-managers', [SuperadminDashboardController::class, 'assignManagersStore'])->name('stores.assign-managers.store');
        Route::post('stores/{store}/enter', [SuperadminDashboardController::class, 'enterStore'])->name('stores.enter');
        
        // Inventory Management
        Route::get('inventory/global-stock', [SuperadminDashboardController::class, 'globalStock'])->name('inventory.global-stock');
        Route::get('inventory/master-catalog', [SuperadminDashboardController::class, 'masterCatalog'])->name('inventory.master-catalog');
        
        // Finance
        Route::get('finance/branch-revenue', [SuperadminDashboardController::class, 'branchRevenue'])->name('finance.branch-revenue');
        Route::get('finance/expenses', [SuperadminDashboardController::class, 'expenses'])->name('finance.expenses');
        Route::get('finance/tax-summary', [SuperadminDashboardController::class, 'taxSummary'])->name('finance.tax-summary');
        
        // Analytics
        Route::get('analytics/sales-performance', [SuperadminDashboardController::class, 'salesPerformance'])->name('analytics.sales-performance');
        Route::get('analytics/top-branches', [SuperadminDashboardController::class, 'topBranches'])->name('analytics.top-branches');
        Route::get('analytics/profit-loss', [SuperadminDashboardController::class, 'enterpriseProfitLoss'])->name('analytics.profit-loss');
        Route::get('analytics/profit-loss/export/pdf', [SuperadminDashboardController::class, 'exportProfitLossPdf'])->name('analytics.profit-loss.export.pdf');
        Route::get('analytics/profit-loss/export/excel', [SuperadminDashboardController::class, 'exportProfitLossExcel'])->name('analytics.profit-loss.export.excel');
        
        // Reports
        Route::get('reports/sales-by-branch', [SuperadminDashboardController::class, 'salesByBranch'])->name('reports.sales-by-branch');
        Route::get('reports/top-performing', [SuperadminDashboardController::class, 'topPerforming'])->name('reports.top-performing');
        
        // Transfer Center
        // IMPORTANT: Specific routes (like 'history', 'requests', 'create') must come BEFORE parameterized routes (like '{transfer}')
        // Otherwise Laravel will try to match 'history' as a transfer ID
        Route::get('transfer/requests', [\Modules\MultiStore\Http\Controllers\StockTransferController::class, 'requests'])->name('transfer.requests');
        Route::get('transfer/create', [\Modules\MultiStore\Http\Controllers\StockTransferController::class, 'create'])->name('transfer.create');
        Route::get('transfer/history', [\Modules\MultiStore\Http\Controllers\StockTransferController::class, 'history'])->name('transfer.history');
        Route::post('transfer', [\Modules\MultiStore\Http\Controllers\StockTransferController::class, 'store'])->name('transfer.store');
        Route::get('transfer/{transfer}', [\Modules\MultiStore\Http\Controllers\StockTransferController::class, 'show'])->name('transfer.show');
        Route::post('transfer/{transfer}/approve', [\Modules\MultiStore\Http\Controllers\StockTransferController::class, 'approve'])->name('transfer.approve');
        Route::post('transfer/{transfer}/reject', [\Modules\MultiStore\Http\Controllers\StockTransferController::class, 'reject'])->name('transfer.reject');
        Route::post('transfer/{transfer}/receive', [\Modules\MultiStore\Http\Controllers\StockTransferController::class, 'receive'])->name('transfer.receive');
        
        // Product Bulk Upload (Super Admin)
        Route::get('products/bulk-upload', [SuperadminDashboardController::class, 'bulkUploadProducts'])->name('products.bulk-upload');
        Route::post('products/bulk-upload', [SuperadminDashboardController::class, 'bulkUploadProductsStore'])->name('products.bulk-upload.store');
        Route::get('products/bulk-upload/template', [SuperadminDashboardController::class, 'bulkUploadProductsTemplate'])->name('products.bulk-upload.template');
        
        // User Management (Super Admin)
        Route::get('users', [SuperadminDashboardController::class, 'users'])->name('users.index');
        Route::get('users/create', [SuperadminDashboardController::class, 'createUser'])->name('users.create');
        Route::post('users', [SuperadminDashboardController::class, 'storeUser'])->name('users.store');
        Route::get('users/{user}/edit', [SuperadminDashboardController::class, 'editUser'])->name('users.edit');
        Route::put('users/{user}', [SuperadminDashboardController::class, 'updateUser'])->name('users.update');
        Route::delete('users/{user}', [SuperadminDashboardController::class, 'deleteUser'])->name('users.delete');
        
        // Global Search
        Route::get('search', [SuperadminDashboardController::class, 'search'])->name('search');
    });

// ============================================
// STORE-SPECIFIC ROUTES
// ============================================

// Store-specific authentication routes (public and for superadmins)
Route::middleware(['web'])
    ->prefix('store/{store}')
    ->name('store.')
    ->group(function () {
        Route::get('login', [StoreAuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [StoreAuthController::class, 'login'])->name('login.post');
        Route::match(['get', 'post'], 'logout', [StoreAuthController::class, 'logout'])->name('logout');
    });

// Store-specific dashboard (protected)
Route::middleware(['web', 'auth', \Modules\MultiStore\Http\Middleware\StoreContext::class])
    ->prefix('store/{store}')
    ->name('store.')
    ->group(function () {
        Route::get('dashboard', function ($store) {
            return view('multistore::dashboard', compact('store'));
        })->name('dashboard');
    });

// Main PMS Store Management routes (for Super Admin)
Route::middleware(['web', 'auth'])
    ->prefix('admin/stores')
    ->name('admin.stores.')
    ->group(function () {
        
        // Store CRUD routes
        Route::get('/', [StoreController::class, 'index'])
            ->name('index')
            ->middleware('permission:view-stores');

        Route::get('create', [StoreController::class, 'create'])
            ->name('create')
            ->middleware('permission:create-stores');

        Route::post('/', [StoreController::class, 'store'])
            ->name('store')
            ->middleware('permission:create-stores');

        // Stock Transfer routes (MUST be before {store} routes to avoid route conflicts)
        Route::get('transfer', [StoreController::class, 'transferIndex'])
            ->name('transfer.index')
            ->middleware('permission:transfer-stock');

        Route::post('transfer', [StoreController::class, 'transferStock'])
            ->name('transfer.store')
            ->middleware('permission:transfer-stock');

        // Store-specific routes (must come after specific routes like 'transfer')
        Route::get('{store}', [StoreController::class, 'show'])
            ->name('show')
            ->middleware('permission:view-stores');

        Route::get('{store}/edit', [StoreController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:edit-stores');

        Route::put('{store}', [StoreController::class, 'update'])
            ->name('update')
            ->middleware('permission:edit-stores');

        Route::delete('{store}', [StoreController::class, 'destroy'])
            ->name('destroy')
            ->middleware('permission:delete-stores');

        // Set default store
        Route::post('{store}/set-default', [StoreController::class, 'setDefault'])
            ->name('set-default')
            ->middleware('permission:manage-stores');

        // Toggle active status
        Route::post('{store}/toggle-status', [StoreController::class, 'toggleStatus'])
            ->name('toggle-status')
            ->middleware('permission:manage-stores');
    });

// Store Switch (for Super Admin to switch context)
Route::middleware(['web', 'auth'])
    ->prefix('admin/stores')
    ->name('admin.stores.')
    ->group(function () {
        Route::post('{store}/switch', [StoreSwitchController::class, 'switch'])
            ->name('switch');
    });
