<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Sale;
use App\Modules\Pos\Models\SaleItem;
use App\Modules\Pos\Models\ProductBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesReturnController extends Controller
{
    /**
     * Display the sales return form (list of sales)
     */
    public function index(Request $request)
    {
        // Show completed sales and partially refunded sales (so they can be returned again)
        // Full refunds should only appear in history
        $query = Sale::with(['customer', 'items.product'])
            ->whereIn('status', ['completed', 'partially_refunded']);

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereDate('created_at', 'like', "%{$search}%");
            });
        }

        // Date filter
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $sales = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('pos::sales-return.index', compact('sales'));
    }

    /**
     * Show form to create a return for a specific sale
     */
    public function create(Request $request, Sale $sale)
    {
        if ($sale->status !== 'completed') {
            return redirect()
                ->route('admin.pos.sales-return.index')
                ->with('error', 'Only completed sales can be returned.');
        }

        $sale->load(['customer', 'items.product', 'items.batch']);
        
        // Prepare items data for JavaScript
        $saleItems = $sale->items->map(function($item) {
            return [
                'id' => $item->id,
                'price' => (float)$item->price,
                'quantity' => $item->quantity,
                'refunded_quantity' => $item->refunded_quantity ?? 0
            ];
        })->values()->toArray();
        
        return view('pos::sales-return.create', compact('sale', 'saleItems'));
    }

    /**
     * Store the sales return
     */
    public function store(Request $request, Sale $sale)
    {
        // Debug: Log received data
        \Log::info('Sales Return Request', [
            'sale_id' => $sale->id,
            'items_received' => $request->items ?? [],
            'items_count' => count($request->items ?? [])
        ]);

        // Filter out items with 0 or empty quantity before validation
        $filteredItems = [];
        foreach ($request->items ?? [] as $key => $item) {
            if (!empty($item['quantity']) && $item['quantity'] > 0 && !empty($item['item_id'])) {
                $filteredItems[] = $item; // Keep as indexed array
            }
        }

        if (empty($filteredItems)) {
            \Log::warning('Sales Return: No valid items found', ['request_items' => $request->items ?? []]);
            return back()
                ->withInput()
                ->with('error', 'Please select at least one item with a valid return quantity.');
        }

        // Replace items with filtered array
        $request->merge(['items' => $filteredItems]);
        
        \Log::info('Sales Return: Filtered items', ['filtered_count' => count($filteredItems), 'items' => $filteredItems]);

        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:sale_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'return_note' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();

        try {
            $returnTotal = 0;
            $processedItems = 0;

            // Process each returned item
            foreach ($request->items as $returnItem) {
                // Skip if quantity is 0 or not set (double check)
                if (empty($returnItem['quantity']) || $returnItem['quantity'] <= 0) {
                    continue;
                }

                $saleItem = SaleItem::lockForUpdate()
                    ->with(['product', 'batch'])
                    ->where('id', $returnItem['item_id'])
                    ->where('sale_id', $sale->id)
                    ->firstOrFail();

                // Calculate available quantity (considering already refunded items)
                $availableQty = $saleItem->quantity - ($saleItem->refunded_quantity ?? 0);

                // Validate return quantity
                if ($returnItem['quantity'] > $availableQty) {
                    throw new \Exception("Return quantity cannot exceed available quantity for item: {$saleItem->product->name}");
                }

                // CRITICAL: Add stock back to the SPECIFIC batch_id from the original sale
                if (!$saleItem->batch_id) {
                    throw new \Exception("Cannot return item without batch_id: {$saleItem->product->name}. Batch tracking is required.");
                }

                $batch = ProductBatch::lockForUpdate()->findOrFail($saleItem->batch_id);
                
                // Store original stock for verification
                $originalBatchStock = $batch->stock;
                
                // Increment batch stock using direct DB update to ensure it works
                DB::table('product_batches')
                    ->where('id', $batch->id)
                    ->increment('stock', $returnItem['quantity']);
                
                // Refresh to get updated value
                $batch->refresh();
                
                // Verify the update worked
                if ($batch->stock != ($originalBatchStock + $returnItem['quantity'])) {
                    throw new \Exception("Batch stock update failed for: {$saleItem->product->name}. Expected: " . ($originalBatchStock + $returnItem['quantity']) . ", Got: {$batch->stock}");
                }

                // Add stock back to product (aggregate stock)
                $product = $saleItem->product;
                $originalProductStock = $product->stock;
                
                DB::table('products')
                    ->where('id', $product->id)
                    ->increment('stock', $returnItem['quantity']);
                
                $product->refresh();
                
                // Verify product stock update
                if ($product->stock != ($originalProductStock + $returnItem['quantity'])) {
                    throw new \Exception("Product stock update failed for: {$saleItem->product->name}");
                }

                // Update sale item refunded quantities
                $saleItem->increment('refunded_quantity', $returnItem['quantity']);
                $refundAmount = $saleItem->price * $returnItem['quantity'];
                $saleItem->increment('refund_amount', $refundAmount);

                $returnTotal += $refundAmount;
                $processedItems++;
            }

            // Validate that at least one item was processed
            if ($processedItems === 0) {
                throw new \Exception('No items were processed. Please ensure at least one item has a valid return quantity.');
            }

            // Reload sale items to get updated refund amounts
            $sale->refresh();
            $sale->load('items');
            
            // Update sale status and return note
            $totalRefunded = $sale->items->sum('refund_amount');
            $updateData = [
                'action_note' => $request->return_note,
            ];
            
            if ($totalRefunded >= $sale->grand_total) {
                $updateData['status'] = 'refunded';
                $updateData['refunded_at'] = now();
            } else {
                $updateData['status'] = 'partially_refunded';
            }
            
            $sale->update($updateData);

            DB::commit();

            \Log::info('Sales Return: Success', [
                'sale_id' => $sale->id,
                'processed_items' => $processedItems,
                'return_total' => $returnTotal
            ]);

            return redirect()
                ->route('admin.pos.sales-return.index')
                ->with('success', 'Return processed successfully! ' . $processedItems . ' item(s) returned. Stock has been added back to inventory. Batch quantities updated.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->with('error', 'Return failed: ' . $e->getMessage());
        }
    }
}

