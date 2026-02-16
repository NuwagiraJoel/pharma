<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Purchase\Http\Controllers\PurchaseController;
use App\Modules\Purchase\Http\Controllers\VendorController;
use App\Modules\Purchase\Http\Controllers\ReturnPurchaseController;
use App\Modules\Purchase\Http\Controllers\PurchaseReturnHistoryController;

/**
 * Purchase & Vendor routes
 */

Route::middleware(['web', 'auth'])
    ->prefix('admin/purchase')
    ->name('admin.purchase.')
    ->group(function () {
        // Purchase listing (Purchase Invoice list)
        Route::get('/', [PurchaseController::class, 'index'])
            ->name('index')
            ->middleware('permission:purchase.view');

        // Vendor management - MUST be before {purchase} route to avoid conflict
        Route::prefix('vendors')
            ->name('vendors.')
            ->group(function () {
                Route::get('/', [VendorController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:purchase.view');

                Route::get('create', [VendorController::class, 'create'])
                    ->name('create')
                    ->middleware('permission:purchase.create');

                Route::post('/', [VendorController::class, 'store'])
                    ->name('store')
                    ->middleware('permission:purchase.create');

                Route::get('{vendor}', [VendorController::class, 'show'])
                    ->name('show')
                    ->middleware('permission:purchase.view');

                Route::get('{vendor}/edit', [VendorController::class, 'edit'])
                    ->name('edit')
                    ->middleware('permission:purchase.edit');

                Route::put('{vendor}', [VendorController::class, 'update'])
                    ->name('update')
                    ->middleware('permission:purchase.edit');

                Route::delete('{vendor}', [VendorController::class, 'destroy'])
                    ->name('destroy')
                    ->middleware('permission:purchase.delete');
            });

        // Return Purchase - MUST be before {purchase} route to avoid conflict
        Route::get('returns', [ReturnPurchaseController::class, 'index'])
            ->name('returns.index')
            ->middleware('permission:purchase.view');

        Route::get('returns/create/{purchase}', [ReturnPurchaseController::class, 'create'])
            ->name('returns.create')
            ->middleware('permission:purchase.edit');

        Route::post('returns/{purchase}', [ReturnPurchaseController::class, 'store'])
            ->name('returns.store')
            ->middleware('permission:purchase.edit');

        Route::get('returns/history', [PurchaseReturnHistoryController::class, 'index'])
            ->name('returns.history')
            ->middleware('permission:purchase.view');

        // Create new purchase
        Route::get('create', [PurchaseController::class, 'create'])
            ->name('create')
            ->middleware('permission:purchase.create');

        Route::post('/', [PurchaseController::class, 'store'])
            ->name('store')
            ->middleware('permission:purchase.create');

        // View single purchase - MUST be after specific routes like 'vendors' and 'returns'
        Route::get('{purchase}', [PurchaseController::class, 'show'])
            ->name('show')
            ->middleware('permission:purchase.view');

        // Download PDF invoice
        Route::get('{purchase}/pdf', [PurchaseController::class, 'pdf'])
            ->name('pdf')
            ->middleware('permission:purchase.view');

        // Process payment for a purchase
        Route::post('{purchase}/pay', [PurchaseController::class, 'pay'])
            ->name('pay')
            ->middleware('permission:purchase.edit');
    });
