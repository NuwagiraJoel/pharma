<?php

/**
 * Medicine Care - Pharmacy Management System
 * * This file is part of the Medicine Care PMS project.
 *
 * @package    MedicineCare
 * @author     Masud Hossen <https://codecanyon.net/user/ayaantec>
 * @copyright  2025 Masud Hossen (ayaantec)
 * @license    Envato Market Regular/Extended License
 * @version    2.0.0
 * @link       https://codecanyon.net/user/ayaantec
 */

namespace App\Modules\Purchase\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Purchase\Models\Purchase;
use App\Modules\Purchase\Models\PurchaseItem;
use App\Modules\Pos\Models\ProductBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReturnPurchaseController extends Controller
{
    /**
     * Display the return purchase form
     */
    public function index(Request $request)
    {
        // Show purchases that are not fully returned
        // Include: purchases that haven't been returned (returned_at is null)
        // AND purchases that have been partially returned (returned_at is not null but payment_status is not 'returned')
        // Fully returned purchases should only appear in history
        $query = Purchase::with(['vendor', 'items.product'])
            ->where(function($q) {
                $q->whereNull('returned_at')
                  ->orWhere(function($subQ) {
                      $subQ->whereNotNull('returned_at')
                           ->where('payment_status', '!=', 'returned');
                  });
            });

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('vendor', function ($vendorQuery) use ($search) {
                        $vendorQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereDate('purchase_date', 'like', "%{$search}%");
            });
        }

        // Date filter
        if ($request->filled('date_from')) {
            $query->whereDate('purchase_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('purchase_date', '<=', $request->date_to);
        }

        $purchases = $query->orderBy('purchase_date', 'desc')->paginate(20);

        return view('purchase::returns.index', compact('purchases'));
    }

    /**
     * Show form to create a return for a specific purchase
     */
    public function create(Request $request, Purchase $purchase)
    {
        $purchase->load(['vendor', 'items.product', 'items.batch']);
        
        // Prepare items data for JavaScript (only items with available quantity)
        $purchaseItems = $purchase->items->map(function($item) {
            $availableQty = $item->quantity - ($item->returned_quantity ?? 0);
            return [
                'id' => $item->id,
                'purchase_price' => (float)$item->purchase_price,
                'quantity' => $item->quantity,
                'returned_quantity' => $item->returned_quantity ?? 0,
                'available_quantity' => $availableQty
            ];
        })->filter(function($item) {
            return $item['available_quantity'] > 0;
        })->values()->toArray();
        
        return view('purchase::returns.create', compact('purchase', 'purchaseItems'));
    }

    /**
     * Store the return purchase
     */
    public function store(Request $request, Purchase $purchase)
    {
        // Debug: Log received data
        \Log::info('Purchase Return Request', [
            'purchase_id' => $purchase->id,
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
            \Log::warning('Purchase Return: No valid items found', ['request_items' => $request->items ?? []]);
            return back()
                ->withInput()
                ->with('error', 'Please select at least one item with a valid return quantity.');
        }

        // Replace items with filtered array
        $request->merge(['items' => $filteredItems]);
        
        \Log::info('Purchase Return: Filtered items', ['filtered_count' => count($filteredItems), 'items' => $filteredItems]);

        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:purchase_items,id',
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

                $purchaseItem = PurchaseItem::lockForUpdate()
                    ->with(['product', 'batch'])
                    ->where('id', $returnItem['item_id'])
                    ->where('purchase_id', $purchase->id)
                    ->firstOrFail();

                // Calculate available quantity (considering already returned items)
                $availableQty = $purchaseItem->quantity - ($purchaseItem->returned_quantity ?? 0);

                // Validate return quantity doesn't exceed available quantity
                if ($returnItem['quantity'] > $availableQty) {
                    throw new \Exception("Return quantity cannot exceed available quantity for item: {$purchaseItem->product->name}. Available: {$availableQty}, Requested: {$returnItem['quantity']}");
                }

                // CRITICAL: Reduce stock from the SPECIFIC batch_id from the original purchase
                if (!$purchaseItem->batch_id) {
                    throw new \Exception("Cannot return item without batch_id: {$purchaseItem->product->name}. Batch tracking is required.");
                }

                $batch = ProductBatch::lockForUpdate()->findOrFail($purchaseItem->batch_id);
                
                // Store original stock for verification
                $originalBatchStock = $batch->stock;
                
                // Validate: Prevent negative stock
                if ($batch->stock < $returnItem['quantity']) {
                    throw new \Exception("Insufficient stock in batch for item: {$purchaseItem->product->name}. Available: {$batch->stock}, Requested: {$returnItem['quantity']}");
                }

                // Decrement batch stock using direct DB update to ensure it works
                DB::table('product_batches')
                    ->where('id', $batch->id)
                    ->decrement('stock', $returnItem['quantity']);
                
                // Refresh to get updated value
                $batch->refresh();
                
                // Verify the update worked and didn't go negative
                $expectedStock = $originalBatchStock - $returnItem['quantity'];
                if ($batch->stock != $expectedStock) {
                    throw new \Exception("Batch stock update failed for: {$purchaseItem->product->name}. Expected: {$expectedStock}, Got: {$batch->stock}");
                }
                
                if ($batch->stock < 0) {
                    throw new \Exception("Stock cannot be negative. Batch stock error for: {$purchaseItem->product->name}");
                }

                // Reduce product stock (aggregate stock)
                $product = $purchaseItem->product;
                $originalProductStock = $product->stock;
                
                // Validate product stock won't go negative
                if ($product->stock < $returnItem['quantity']) {
                    throw new \Exception("Insufficient product stock for: {$purchaseItem->product->name}. Available: {$product->stock}, Requested: {$returnItem['quantity']}");
                }
                
                // Decrement using direct DB update
                DB::table('products')
                    ->where('id', $product->id)
                    ->decrement('stock', $returnItem['quantity']);
                
                $product->refresh();
                
                // Verify product stock update
                $expectedProductStock = $originalProductStock - $returnItem['quantity'];
                if ($product->stock != $expectedProductStock) {
                    throw new \Exception("Product stock update failed for: {$purchaseItem->product->name}");
                }

                // Update purchase item returned quantities (like sales return)
                $purchaseItem->increment('returned_quantity', $returnItem['quantity']);
                $returnAmount = $purchaseItem->purchase_price * $returnItem['quantity'];
                $purchaseItem->increment('return_amount', $returnAmount);

                $returnTotal += $returnAmount;
                $processedItems++;
            }

            // Validate that at least one item was processed
            if ($processedItems === 0) {
                throw new \Exception('No items were processed. Please ensure at least one item has a valid return quantity.');
            }

            // Reload purchase items to get updated return amounts
            $purchase->refresh();
            $purchase->load('items');
            
            // Update purchase record
            $totalReturned = $purchase->items->sum('return_amount');
            $updateData = [
                'returned_at' => now(),
                'return_note' => $request->return_note,
                'returned_by' => Auth::id(),
            ];
            
            // Update payment status if fully returned
            if ($totalReturned >= $purchase->grand_total) {
                $updateData['payment_status'] = 'returned';
            }
            
            $purchase->update($updateData);

            DB::commit();

            \Log::info('Purchase Return: Success', [
                'purchase_id' => $purchase->id,
                'processed_items' => $processedItems,
                'return_total' => $returnTotal
            ]);

            return redirect()
                ->route('admin.purchase.returns.index')
                ->with('success', 'Return processed successfully! ' . $processedItems . ' item(s) returned. Stock has been reduced from inventory. Batch quantities updated.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->with('error', 'Return failed: ' . $e->getMessage());
        }
    }
}


