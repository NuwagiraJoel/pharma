<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Pos\Http\Controllers\Web\PosDashboardController;
use App\Modules\Pos\Http\Controllers\Web\PosInvoiceController;
use App\Modules\Pos\Http\Controllers\Web\PosRefundController;
use App\Modules\Pos\Http\Controllers\Web\BatchStockController;
use App\Modules\Pos\Http\Controllers\Web\CustomerController;
use App\Modules\Pos\Http\Controllers\Web\CustomerManagementController;
use App\Modules\Pos\Http\Controllers\Web\DueManagementController;
use App\Modules\Pos\Http\Controllers\Web\SalesHistoryController;
use App\Modules\Pos\Http\Controllers\Web\SalesReturnController;
use App\Modules\Pos\Http\Controllers\Web\SalesReturnHistoryController;

// CRITICAL: Protected by 'installed' middleware - blocks access until installation completes
Route::middleware(['web', 'auth', 'installed'])
    ->prefix('admin/pos')
    ->name('admin.pos.')
    ->group(function () {

        // Dashboard
        Route::get('/', [PosDashboardController::class, 'index'])
            ->name('dashboard')
            ->middleware('permission:pos.access');

        // Invoice
        Route::get('invoice/{sale}', [PosInvoiceController::class, 'show'])
            ->name('invoice.show')
            ->middleware('permission:pos.view');

        Route::get('invoice/{sale}/pdf', [PosInvoiceController::class, 'pdf'])
            ->name('invoice.pdf')
            ->middleware('permission:pos.view');

        Route::get('invoice/{sale}/thermal', [PosInvoiceController::class, 'thermal'])
            ->name('invoice.thermal')
            ->middleware('permission:pos.view');

        Route::get('invoice/{sale}/refund/pdf', [PosInvoiceController::class, 'refundPdf'])
            ->name('invoice.refund.pdf')
            ->middleware('permission:pos.view');

        Route::get('invoice/{sale}/return/thermal', [PosInvoiceController::class, 'returnThermal'])
            ->name('invoice.return.thermal')
            ->middleware('permission:pos.view');

        // Refund / Void
        Route::get('sale/{sale}/void', [PosRefundController::class, 'showVoid'])
            ->name('sale.void.show')
            ->middleware('permission:pos.void');
        Route::post('sale/{sale}/void', [PosRefundController::class, 'void'])
            ->name('sale.void')
            ->middleware('permission:pos.void');

        Route::post('sale/{sale}/refund', [PosRefundController::class, 'refund'])
            ->name('sale.refund')
            ->middleware('permission:pos.refund');

        // Sales History
        Route::get('sales', [SalesHistoryController::class, 'index'])
            ->name('sales.index')
            ->middleware('permission:pos.view');

        // Sales Return
        Route::get('sales-return', [SalesReturnController::class, 'index'])
            ->name('sales-return.index')
            ->middleware('permission:pos.view');

        Route::get('sales-return/create/{sale}', [SalesReturnController::class, 'create'])
            ->name('sales-return.create')
            ->middleware('permission:pos.refund');

        Route::post('sales-return/{sale}', [SalesReturnController::class, 'store'])
            ->name('sales-return.store')
            ->middleware('permission:pos.refund');

        Route::get('sales-return/history', [SalesReturnHistoryController::class, 'index'])
            ->name('sales-return.history')
            ->middleware('permission:pos.view');

        // Batch Stock Report
        Route::get('batch-stock', [BatchStockController::class, 'index'])
            ->name('batch.stock')
            ->middleware('permission:inventory.view');
        Route::get('batch-stock/export', [BatchStockController::class, 'export'])
            ->name('batch.stock.export')
            ->middleware('permission:inventory.view');

        // POS AJAX Customer endpoints (JSON)
        Route::get('customers', [CustomerController::class, 'index'])
            ->name('customers.index')
            ->middleware('permission:pos.view');
        Route::post('customers', [CustomerController::class, 'store'])
            ->name('customers.store')
            ->middleware('permission:pos.access');
    });

// Customer Management (All Customers & Due Management screens)
// CRITICAL: Protected by 'installed' middleware - blocks access until installation completes
Route::middleware(['web', 'auth', 'installed'])
    ->prefix('admin/customers')
    ->name('admin.customers.')
    ->group(function () {
        // All Customers listing & CRUD
        Route::get('/', [CustomerManagementController::class, 'index'])
            ->name('index')
            ->middleware('permission:pos.view');
        Route::post('/', [CustomerManagementController::class, 'store'])
            ->name('store')
            ->middleware('permission:pos.access');
        // Bulk delete must come before {customer} route to avoid route conflicts
        Route::delete('bulk-delete', [CustomerManagementController::class, 'bulkDestroy'])
            ->name('bulk-delete')
            ->middleware('permission:pos.access');
        Route::put('{customer}', [CustomerManagementController::class, 'update'])
            ->name('update')
            ->middleware('permission:pos.access');
        Route::delete('{customer}', [CustomerManagementController::class, 'destroy'])
            ->name('destroy')
            ->middleware('permission:pos.access');

        // Due Management
        Route::get('due', [DueManagementController::class, 'index'])
            ->name('due.index')
            ->middleware('permission:pos.view');
        Route::post('{customer}/pay', [DueManagementController::class, 'pay'])
            ->name('due.pay')
            ->middleware('permission:pos.access');
        Route::post('{customer}/adjust', [DueManagementController::class, 'adjust'])
            ->name('due.adjust')
            ->middleware('permission:pos.access');
    });
