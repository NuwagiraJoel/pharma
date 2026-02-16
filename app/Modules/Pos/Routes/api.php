<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Pos\Http\Controllers\Api\PosController;
use App\Modules\Pos\Models\ProductBatch;

Route::prefix('api/pos')
    ->name('api.pos.')
    ->middleware(['web', 'auth'])
    ->group(function () {

        // ✅ POS Sale (ONLY ONE)
        Route::post('sale', [PosController::class, 'store'])
            ->name('sale.store');

        // ✅ Product batches (FEFO)
        Route::get('product/{product}/batches', function ($productId) {
            return ProductBatch::where('product_id', $productId)
                ->where('stock', '>', 0)
                ->orderBy('expiry_date')
                ->get([
                    'id',
                    'batch_no',
                    'expiry_date',
                    'stock',
                ]);
        })->name('product.batches');

        // ✅ Get sale items for "Sale Now" functionality
        Route::get('sale/{sale}/items', function ($saleId) {
            $sale = \App\Modules\Pos\Models\Sale::with('items.product', 'items.batch')->findOrFail($saleId);

            $items = $sale->items->map(function ($item) {
                return [
                    'product_id' => $item->product_id,
                    'batch_id' => $item->batch_id,
                    'quantity' => $item->quantity,
                    'price' => (float) $item->price,
                ];
            });

            return response()->json([
                'success' => true,
                'items' => $items,
            ]);
        })->name('sale.items');
    });
