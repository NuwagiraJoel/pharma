<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Reports\Http\Controllers\ReportController;

Route::middleware(['web', 'auth'])
    ->prefix('admin/reports')
    ->name('admin.reports.')
    ->group(function () {

        // Reports Dashboard
        Route::get('/', [ReportController::class, 'index'])
            ->name('index')
            ->middleware('permission:reports.view');

        // Sales Reports
        Route::get('sales', [ReportController::class, 'sales'])
            ->name('sales')
            ->middleware('permission:reports.view');

        Route::get('sales/export', [ReportController::class, 'salesExport'])
            ->name('sales.export')
            ->middleware('permission:reports.export');

        // Purchase Reports
        Route::get('purchases', [ReportController::class, 'purchases'])
            ->name('purchases')
            ->middleware('permission:reports.view');

        Route::get('purchases/export', [ReportController::class, 'purchasesExport'])
            ->name('purchases.export')
            ->middleware('permission:reports.export');

        // Stock Reports
        Route::get('stock/batch', [ReportController::class, 'batchStock'])
            ->name('stock.batch')
            ->middleware('permission:reports.view');

        Route::get('stock/expiry', [ReportController::class, 'expiry'])
            ->name('stock.expiry')
            ->middleware('permission:reports.view');

        Route::get('stock/low', [ReportController::class, 'lowStock'])
            ->name('stock.low')
            ->middleware('permission:reports.view');

        // Refund & Void Reports
        Route::get('refunds', [ReportController::class, 'refunds'])
            ->name('refunds')
            ->middleware('permission:reports.view');

        // Vendor-wise Reports
        Route::get('vendor', [ReportController::class, 'vendorWise'])
            ->name('vendor')
            ->middleware('permission:reports.view');

        // Product-wise Reports
        Route::get('product', [ReportController::class, 'productWise'])
            ->name('product')
            ->middleware('permission:reports.view');
    });























