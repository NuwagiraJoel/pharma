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

namespace Modules\MultiStore\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Modules\MultiStore\Models\StockTransfer;
use Modules\MultiStore\Models\Store;
use App\Modules\Pos\Models\ProductBatch;

class StockTransferController extends Controller
{
    /**
     * Display pending transfer requests.
     */
    public function requests(): View
    {
        $transfers = StockTransfer::with(['fromStore', 'toStore', 'requester', 'items'])
            ->where('status', 'pending')
            ->latest()
            ->paginate(15);
        
        return view('multistore::superadmin.transfers.requests', compact('transfers'));
    }

    /**
     * Show the form for creating a new transfer.
     */
    public function create(): View
    {
        $stores = Store::whereNull('deleted_at')->where('is_active', true)->get();
        
        // Get products for the form
        $products = [];
        if (class_exists(\App\Modules\Pos\Models\Product::class)) {
            $products = \App\Modules\Pos\Models\Product::withoutGlobalScopes()
                ->where('is_active', true)
                ->select('id', 'name', 'sku', 'stock', 'store_id')
                ->get();
        }
        
        return view('multistore::superadmin.transfers.create', compact('stores', 'products'));
    }

    /**
     * Store a newly created transfer.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'from_store_id' => ['required', 'exists:stores,id'],
            'to_store_id' => ['required', 'exists:stores,id', 'different:from_store_id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        // Use database transaction to ensure atomicity
        $transfer = DB::transaction(function () use ($validated) {
            $transfer = StockTransfer::create([
                'from_store_id' => $validated['from_store_id'],
                'to_store_id' => $validated['to_store_id'],
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
                'requested_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                $transfer->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity_requested' => $item['quantity'],
                ]);
            }

            return $transfer;
        });

        return redirect()->route('superadmin.transfer.history')
            ->with('success', 'Stock transfer request created successfully.');
    }

    /**
     * Display transfer history.
     */
    public function history(): View
    {
        $transfers = StockTransfer::with(['fromStore', 'toStore', 'requester', 'approver'])
            ->latest()
            ->paginate(15);
        
        return view('multistore::superadmin.transfers.history', compact('transfers'));
    }

    /**
     * Display the specified transfer.
     */
    public function show(StockTransfer $transfer): View
    {
        $transfer->load(['fromStore', 'toStore', 'requester', 'approver', 'items']);
        return view('multistore::superadmin.transfers.show', compact('transfer'));
    }

    /**
     * Approve a transfer request.
     */
    public function approve(Request $request, StockTransfer $transfer): RedirectResponse
    {
        if ($transfer->status !== 'pending') {
            return redirect()->back()->with('error', 'Only pending transfers can be approved.');
        }

        try {
            DB::transaction(function () use ($transfer) {
                // Deduct stock from from_store
                foreach ($transfer->items as $item) {
                    $product = $item->product;
                    
                    // Find product in from_store
                    $fromStoreProduct = \App\Modules\Pos\Models\Product::withoutGlobalScopes()
                        ->where('id', $product->id)
                        ->where('store_id', $transfer->from_store_id)
                        ->first();
                    
                    if (!$fromStoreProduct) {
                        throw new \Exception("Product '{$product->name}' not found in source store.");
                    }
                    
                    if ($fromStoreProduct->stock < $item->quantity_requested) {
                        throw new \Exception("Insufficient stock for product '{$product->name}'. Available: {$fromStoreProduct->stock}, Requested: {$item->quantity_requested}");
                    }
                    
                    // Deduct from batches (FEFO) and store allocations in notes
                    $remaining = (int) $item->quantity_requested;
                    $allocations = [];
                    $batches = ProductBatch::withoutGlobalScopes()
                        ->where('product_id', $fromStoreProduct->id)
                        ->where('store_id', $transfer->from_store_id)
                        ->where('stock', '>', 0)
                        ->orderBy('expiry_date', 'asc')
                        ->get();

                    foreach ($batches as $batch) {
                        if ($remaining <= 0) {
                            break;
                        }
                        $take = min($remaining, (int) $batch->stock);
                        if ($take <= 0) {
                            continue;
                        }
                        $batch->decrement('stock', $take);
                        $allocations[] = [
                            'batch_no' => $batch->batch_no,
                            'expiry_date' => $batch->expiry_date ? $batch->expiry_date->format('Y-m-d') : null,
                            'quantity' => $take,
                        ];
                        $remaining -= $take;
                    }

                    if ($remaining > 0) {
                        throw new \Exception("Insufficient batch stock for product '{$product->name}'. Requested: {$item->quantity_requested}");
                    }

                    // Deduct from from_store
                    $fromStoreProduct->decrement('stock', $item->quantity_requested);
                    $itemNotes = ['batch_allocations' => $allocations];
                    if (!empty($item->notes)) {
                        $itemNotes['user_notes'] = $item->notes;
                    }
                    $item->update([
                        'quantity_sent' => $item->quantity_requested,
                        'notes' => json_encode($itemNotes),
                    ]);
                }
                
                $transfer->update([
                    'status' => 'approved',
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);
            });

            return redirect()->back()->with('success', 'Transfer approved successfully. Stock deducted from source store.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to approve transfer: ' . $e->getMessage());
        }
    }

    /**
     * Reject a transfer request.
     */
    public function reject(Request $request, StockTransfer $transfer): RedirectResponse
    {
        if ($transfer->status !== 'pending') {
            return redirect()->back()->with('error', 'Only pending transfers can be rejected.');
        }

        $transfer->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Transfer rejected.');
    }

    /**
     * Mark a transfer as received.
     */
    public function receive(Request $request, StockTransfer $transfer): RedirectResponse
    {
        if ($transfer->status !== 'approved') {
            return redirect()->back()->with('error', 'Only approved transfers can be received.');
        }

        try {
            DB::transaction(function () use ($transfer) {
                // Add stock to to_store
                foreach ($transfer->items as $item) {
                    $product = $item->product;
                    $quantityToReceive = (int) ($item->quantity_sent ?? $item->quantity_requested);
                    if ($quantityToReceive <= 0) {
                        continue;
                    }

                    // Decode batch allocations from notes (if present)
                    $batchAllocations = [];
                    if (!empty($item->notes)) {
                        $decoded = json_decode($item->notes, true);
                        if (is_array($decoded) && isset($decoded['batch_allocations']) && is_array($decoded['batch_allocations'])) {
                            $batchAllocations = $decoded['batch_allocations'];
                        }
                    }
                    
                    // Find product in to_store by barcode or SKU (since barcode is globally unique)
                    $toStoreProduct = \App\Modules\Pos\Models\Product::withoutGlobalScopes()
                        ->where('store_id', $transfer->to_store_id)
                        ->where(function($query) use ($product) {
                            if ($product->barcode) {
                                $query->where('barcode', $product->barcode);
                            }
                            if ($product->sku) {
                                $query->orWhere('sku', $product->sku);
                            }
                        })
                        ->first();
                    
                    if (!$toStoreProduct) {
                        // Product doesn't exist in destination store, create it
                        // Generate unique barcode and SKU for the destination store
                        $store = Store::find($transfer->to_store_id);
                        $storeCode = $store ? $store->code : 'STORE';
                        
                        // Generate unique barcode
                        $newBarcode = $product->barcode;
                        if ($product->barcode) {
                            // Check if barcode exists globally, if so, generate new one
                            $barcodeExists = \App\Modules\Pos\Models\Product::withoutGlobalScopes()
                                ->where('barcode', $product->barcode)
                                ->exists();
                            
                            if ($barcodeExists) {
                                $newBarcode = 'BC-' . $storeCode . '-' . now()->format('Ymd') . '-' . strtoupper(uniqid());
                            }
                        } else {
                            $newBarcode = 'BC-' . $storeCode . '-' . now()->format('Ymd') . '-' . strtoupper(uniqid());
                        }
                        
                        // Generate unique SKU
                        $newSku = $product->sku;
                        if ($product->sku) {
                            $skuExists = \App\Modules\Pos\Models\Product::withoutGlobalScopes()
                                ->where('sku', $product->sku)
                                ->exists();
                            
                            if ($skuExists) {
                                $newSku = 'SKU-' . $storeCode . '-' . now()->format('Ymd') . '-' . strtoupper(uniqid());
                            }
                        } else {
                            $newSku = 'SKU-' . $storeCode . '-' . now()->format('Ymd') . '-' . strtoupper(uniqid());
                        }
                        
                        // Resolve vendor for destination store (vendor is store-scoped)
                        $vendorId = null;
                        if ($product->vendor_id) {
                            try {
                                $sourceVendor = \App\Modules\Purchase\Models\Vendor::withoutGlobalScopes()
                                    ->find($product->vendor_id);
                                if ($sourceVendor) {
                                    $vendorId = \App\Modules\Purchase\Models\Vendor::withoutGlobalScopes()
                                        ->where('store_id', $transfer->to_store_id)
                                        ->where(function ($q) use ($sourceVendor) {
                                            $q->where('name', $sourceVendor->name)
                                              ->orWhere('company_name', $sourceVendor->company_name);
                                        })
                                        ->value('id');
                                    if (!$vendorId) {
                                        $newVendor = \App\Modules\Purchase\Models\Vendor::withoutGlobalScopes()->create([
                                            'name' => $sourceVendor->name,
                                            'company_name' => $sourceVendor->company_name,
                                            'email' => $sourceVendor->email,
                                            'phone' => $sourceVendor->phone,
                                            'address' => $sourceVendor->address,
                                            'city' => $sourceVendor->city,
                                            'state' => $sourceVendor->state,
                                            'zip_code' => $sourceVendor->zip_code,
                                            'country' => $sourceVendor->country,
                                            'tax_id' => $sourceVendor->tax_id,
                                            'notes' => $sourceVendor->notes,
                                            'is_active' => $sourceVendor->is_active,
                                            'store_id' => $transfer->to_store_id,
                                        ]);
                                        $vendorId = $newVendor ? $newVendor->id : null;
                                    }
                                }
                            } catch (\Exception $e) {
                                $vendorId = null;
                            }
                        }

                        // Create product in destination store
                        $toStoreProduct = \App\Modules\Pos\Models\Product::withoutGlobalScopes()->create([
                            'category_id' => $product->category_id,
                            'vendor_id' => $vendorId,
                            'store_id' => $transfer->to_store_id,
                            'sku' => $newSku,
                            'barcode' => $newBarcode,
                            'name' => $product->name,
                            'strength' => $product->strength,
                            'unit_type' => $product->unit_type,
                            'price' => $product->price,
                            'purchase_price' => $product->purchase_price,
                            'markup_percent' => $product->markup_percent,
                            'stock' => 0,
                            'low_stock_threshold' => $product->low_stock_threshold,
                            'image' => $product->image,
                            'description' => $product->description,
                            'is_active' => $product->is_active,
                        ]);
                    }
                    
                    // Add stock to destination product
                    $toStoreProduct->increment('stock', $quantityToReceive);

                    // Create/update batches in destination store based on allocations
                    if (!empty($batchAllocations)) {
                        foreach ($batchAllocations as $allocation) {
                            $batchNo = $allocation['batch_no'] ?? null;
                            $expiryDate = $allocation['expiry_date'] ?? null;
                            $qty = (int) ($allocation['quantity'] ?? 0);
                            if (empty($batchNo) || empty($expiryDate) || $qty <= 0) {
                                continue;
                            }

                            $destBatch = ProductBatch::withoutGlobalScopes()
                                ->where('product_id', $toStoreProduct->id)
                                ->where('store_id', $transfer->to_store_id)
                                ->where('batch_no', $batchNo)
                                ->first();

                            if ($destBatch) {
                                $destBatch->increment('stock', $qty);
                            } else {
                                ProductBatch::withoutGlobalScopes()->create([
                                    'product_id' => $toStoreProduct->id,
                                    'store_id' => $transfer->to_store_id,
                                    'batch_no' => $batchNo,
                                    'expiry_date' => $expiryDate,
                                    'stock' => $qty,
                                ]);
                            }
                        }
                    } else {
                        // Fallback: create a transfer batch so product always has a batch
                        $fallbackBatchNo = 'TRANSFER-' . $transfer->id . '-' . $item->id;
                        $fallbackExpiry = now()->addYear()->format('Y-m-d');
                        $destBatch = ProductBatch::withoutGlobalScopes()
                            ->where('product_id', $toStoreProduct->id)
                            ->where('store_id', $transfer->to_store_id)
                            ->where('batch_no', $fallbackBatchNo)
                            ->first();
                        if ($destBatch) {
                            $destBatch->increment('stock', $quantityToReceive);
                        } else {
                            ProductBatch::withoutGlobalScopes()->create([
                                'product_id' => $toStoreProduct->id,
                                'store_id' => $transfer->to_store_id,
                                'batch_no' => $fallbackBatchNo,
                                'expiry_date' => $fallbackExpiry,
                                'stock' => $quantityToReceive,
                            ]);
                        }
                    }

                    $item->update(['quantity_received' => $quantityToReceive]);
                }
                
                $transfer->update([
                    'status' => 'received',
                    'received_at' => now(),
                ]);
            });

            return redirect()->back()->with('success', 'Transfer marked as received. Stock added to destination store.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to receive transfer: ' . $e->getMessage());
        }
    }
}
