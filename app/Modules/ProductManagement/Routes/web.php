<?php

use Illuminate\Support\Facades\Route;
use App\Modules\ProductManagement\Http\Controllers\ProductController;
use App\Modules\ProductManagement\Http\Controllers\CategoryController;
use App\Modules\ProductManagement\Http\Controllers\ExpiringAlertController;

Route::middleware(['web', 'auth'])
    ->prefix('admin/products')
    ->name('admin.products.')
    ->group(function () {

        // Products
        Route::get('/', [ProductController::class, 'index'])
            ->name('index')
            ->middleware('permission:products.view');

        Route::get('create', [ProductController::class, 'create'])
            ->name('create')
            ->middleware('permission:products.create');

        Route::post('/', [ProductController::class, 'store'])
            ->name('store')
            ->middleware('permission:products.create');

        Route::get('{product}/edit', [ProductController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:products.edit');

        Route::put('{product}', [ProductController::class, 'update'])
            ->name('update')
            ->middleware('permission:products.edit');

        Route::delete('bulk-delete', [ProductController::class, 'bulkDestroy'])
            ->name('bulk-delete')
            ->middleware('permission:products.delete');

        Route::delete('{product}', [ProductController::class, 'destroy'])
            ->name('destroy')
            ->middleware('permission:products.delete');

        // Bulk Upload
        Route::get('bulk-upload', [ProductController::class, 'bulkUpload'])
            ->name('bulk-upload')
            ->middleware('permission:products.create');

        Route::post('bulk-upload', [ProductController::class, 'bulkUploadStore'])
            ->name('bulk-upload.store')
            ->middleware('permission:products.create');

        Route::get('bulk-upload/template', [ProductController::class, 'bulkUploadTemplate'])
            ->name('bulk-upload.template')
            ->middleware('permission:products.create');

        // Export Products
        Route::get('export', [ProductController::class, 'export'])
            ->name('export')
            ->middleware('permission:products.view');

        // Categories
        Route::prefix('categories')
            ->name('categories.')
            ->group(function () {
                Route::get('/', [CategoryController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:products.view');

                Route::get('create', [CategoryController::class, 'create'])
                    ->name('create')
                    ->middleware('permission:products.create');

                Route::post('/', [CategoryController::class, 'store'])
                    ->name('store')
                    ->middleware('permission:products.create');

                Route::get('{category}/edit', [CategoryController::class, 'edit'])
                    ->name('edit')
                    ->middleware('permission:products.edit');

                Route::put('{category}', [CategoryController::class, 'update'])
                    ->name('update')
                    ->middleware('permission:products.edit');

                Route::delete('{category}', [CategoryController::class, 'destroy'])
                    ->name('destroy')
                    ->middleware('permission:products.delete');
            });

        // Unit Types
        Route::post('units', [ProductController::class, 'storeUnitType'])
            ->name('units.store')
            ->middleware('permission:products.create');
    });

// Expiring Alert (under Inventory)
Route::middleware(['web', 'auth'])
    ->prefix('admin/inventory/expiring-alert')
    ->name('admin.inventory.expiring-alert.')
    ->group(function () {
        Route::get('/', [ExpiringAlertController::class, 'index'])
            ->name('index')
            ->middleware('permission:inventory.view');
    });






