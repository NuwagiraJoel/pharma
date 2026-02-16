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
use App\Modules\Purchase\Models\Vendor;
use App\Modules\Pos\Models\Product;
use App\Modules\Pos\Models\ProductBatch;
use App\Support\MultiStoreHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;

class PurchaseController extends Controller
{
    /**
     * Display a listing of purchases
     */
    public function index(Request $request)
    {
        $query = Purchase::with(['vendor', 'creator']);

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('invoice_no', 'like', '%' . $request->search . '%')
                    ->orWhereHas('vendor', function ($vendorQuery) use ($request) {
                        $vendorQuery->where('name', 'like', '%' . $request->search . '%');
                    });
            });
        }

        // Vendor filter
        if ($request->has('vendor_id') && $request->vendor_id) {
            $query->where('vendor_id', $request->vendor_id);
        }

        // Payment status filter
        if ($request->has('payment_status') && $request->payment_status) {
            $query->where('payment_status', $request->payment_status);
        }

        // Date range filter
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('purchase_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('purchase_date', '<=', $request->date_to);
        }

        // Always order by invoice number (alphabetically/numerically) for consistent sorting
        // Invoice numbers are typically alphanumeric, so ASC order handles both A-Z and 0-9
        // This ensures results are sorted immediately as user types
        $query->orderBy('invoice_no', 'asc');

        $purchases = $query->paginate(20);
        $vendors = Vendor::active()->get();
        $paymentMethods = \App\Models\PaymentMethod::active()->orderBy('order')->get();

        return view('purchase::purchases.index', compact('purchases', 'vendors', 'paymentMethods'));
    }

    /**
     * Show the form for creating a new purchase
     */
    public function create()
    {
        $vendors = Vendor::active()->get();
        $products = Product::active()->with('category')->get();
        $paymentMethods = \App\Models\PaymentMethod::active()->orderBy('order')->get();

        return view('purchase::purchases.create', compact('vendors', 'products', 'paymentMethods'));
    }

    /**
     * Store a newly created purchase (WITH BATCH CREATION & STOCK SYNC)
     */
    public function store(Request $request)
    {
        $request->validate([
            'vendor_id' => 'required|exists:vendors,id',
            'purchase_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:purchase_date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.batch_no' => 'required|string|max:100',
            'items.*.expiry_date' => 'required|date',
            'items.*.purchase_price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|in:cash,bank_transfer,cheque,credit',
            'store_payment_method' => 'nullable|in:store_cash,bank,mfs',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();

        try {
            // Calculate subtotal
            $subtotal = 0;
            foreach ($request->items as $item) {
                $subtotal += $item['purchase_price'] * $item['quantity'];
            }

            // Calculate tax
            $taxAmount = ($subtotal * ($request->tax_percent ?? 0)) / 100;

            // Calculate grand total
            $grandTotal = ($subtotal - ($request->discount_amount ?? 0)) + $taxAmount;

            // Generate invoice number
            $invoiceNo = 'PUR-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6));

            // Create purchase first (needed for reference_id)
            $purchase = Purchase::create([
                'vendor_id' => $request->vendor_id,
                'invoice_no' => $invoiceNo,
                'purchase_date' => $request->purchase_date,
                'due_date' => $request->due_date,
                'subtotal' => $subtotal,
                'tax_percent' => $request->tax_percent ?? 0,
                'tax_amount' => $taxAmount,
                'discount_amount' => $request->discount_amount ?? 0,
                'grand_total' => $grandTotal,
                'paid_amount' => 0,
                'payment_status' => 'pending',
                'payment_method' => $request->payment_method,
                'store_payment_method' => $request->store_payment_method,
                'notes' => $request->notes,
                'created_by' => Auth::id(),
            ]);

            // Handle Cash Store payment if store_payment_method is provided
            if ($request->store_payment_method) {
                $cashStore = \App\Models\CashStore::getInstance();
                $balance = $cashStore->getBalance($request->store_payment_method);
                
                if ($balance < $grandTotal) {
                    DB::rollBack();
                    return back()
                        ->withInput()
                        ->with('error', 'Insufficient balance in ' . ucfirst(str_replace('_', ' ', $request->store_payment_method)) . '. Available: ' . \App\Helpers\CurrencyHelper::getSymbol(\App\Models\Setting::get('currency', 'USD')) . number_format($balance, 2));
                }
                
                // Deduct from cash store
                $cashStore->deductBalance(
                    $request->store_payment_method,
                    $grandTotal,
                    "Purchase Order: {$invoiceNo}",
                    Purchase::class,
                    $purchase->id,
                    Auth::id()
                );
                
                // Update purchase payment status
                $purchase->update([
                    'paid_amount' => $grandTotal,
                    'payment_status' => 'paid',
                ]);
            } elseif ($request->payment_method) {
                $purchase->update([
                    'payment_status' => 'paid',
                ]);
            }

            // Process each item: Create batch and sync stock
            foreach ($request->items as $itemData) {
                $product = Product::lockForUpdate()->findOrFail($itemData['product_id']);

                // Check if batch number already exists globally (across all stores and products)
                $existingBatchGlobal = ProductBatch::withoutGlobalScopes()
                    ->where('batch_no', $itemData['batch_no'])
                    ->first();
                
                if ($existingBatchGlobal) {
                    // Get store name if available
                    $storeName = 'Unknown Store';
                    if ($existingBatchGlobal->store_id && MultiStoreHelper::available()) {
                        try {
                            $existingStore = \Modules\MultiStore\Models\Store::find($existingBatchGlobal->store_id);
                            if ($existingStore) {
                                $storeName = $existingStore->name;
                            }
                        } catch (\Exception $e) {
                            // Store model might not be available
                        }
                    }
                    throw new \Exception('Batch Number "' . $itemData['batch_no'] . '" already exists in ' . $storeName . '. Batch numbers must be unique across all stores.');
                }

                // Create or update batch (scoped to this product)
                $batch = ProductBatch::firstOrNew([
                    'product_id' => $product->id,
                    'batch_no' => $itemData['batch_no'],
                    'expiry_date' => $itemData['expiry_date'],
                ]);

                // If batch exists, add to stock; otherwise create new
                if ($batch->exists) {
                    $batch->increment('stock', $itemData['quantity']);
                } else {
                    // Get current store_id from session or product
                    $storeId = null;
                    if (session('current_store_id') && session('store_context') === 'store') {
                        $storeId = session('current_store_id');
                    } elseif ($product->store_id) {
                        $storeId = $product->store_id;
                    }
                    
                    $batch->store_id = $storeId;
                    $batch->stock = $itemData['quantity'];
                    $batch->save();
                }

                // Create purchase item
                $purchaseItem = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'batch_no' => $itemData['batch_no'],
                    'expiry_date' => $itemData['expiry_date'],
                    'purchase_price' => $itemData['purchase_price'],
                    'quantity' => $itemData['quantity'],
                    'total' => $itemData['purchase_price'] * $itemData['quantity'],
                    'batch_id' => $batch->id,
                ]);

                // ✅ AUTO STOCK SYNC: Update product stock
                $product->increment('stock', $itemData['quantity']);

                // Update purchase price if provided
                if ($itemData['purchase_price'] > 0) {
                    $product->update([
                        'purchase_price' => $itemData['purchase_price'],
                    ]);
                }
            }

            DB::commit();

            return redirect()
                ->route('admin.purchase.show', $purchase)
                ->with('success', 'Purchase created successfully. Batches and stock updated.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->with('error', 'Purchase creation failed: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified purchase
     */
    public function show(Purchase $purchase)
    {
        $purchase->load(['vendor', 'items.product', 'items.batch', 'creator']);

        return view('purchase::purchases.show', compact('purchase'));
    }

    /**
     * Generate PDF invoice for purchase
     */
    public function pdf(Purchase $purchase)
    {
        $purchase->load(['vendor', 'items.product', 'items.batch', 'creator']);

        $pdf = Pdf::loadView('purchase::purchases.pdf', compact('purchase'))
            ->setPaper('a4');

        return $pdf->download('Purchase-' . $purchase->invoice_no . '.pdf');
    }

    /**
     * Process payment for a purchase order
     */
    public function pay(Request $request, Purchase $purchase)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:store_cash,bank,mfs',
            'notes' => 'nullable|string',
        ]);

        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);

        $remaining = $purchase->grand_total - ($purchase->paid_amount ?? 0);

        if ($request->amount > $remaining) {
            return response()->json([
                'success' => false,
                'message' => 'Payment amount cannot exceed remaining amount (' . $currencySymbol . number_format($remaining, 2) . ')'
            ], 400);
        }

        DB::beginTransaction();
        try {
            $cashStore = \App\Models\CashStore::getInstance();

            // Check balance
            $balance = $cashStore->getBalance($request->method);
            if ($balance < $request->amount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient balance. Available: ' . $currencySymbol . number_format($balance, 2) . '. Please top up first.'
                ], 400);
            }

            // Deduct from cash store
            $cashStore->deductBalance(
                $request->method,
                $request->amount,
                $request->notes ?? "Payment for Purchase Order: {$purchase->invoice_no}",
                Purchase::class,
                $purchase->id
            );

            // Update purchase
            $newPaidAmount = ($purchase->paid_amount ?? 0) + $request->amount;
            $purchase->update([
                'paid_amount' => $newPaidAmount,
                'store_payment_method' => $request->method,
                'payment_status' => $newPaidAmount >= $purchase->grand_total ? 'paid' : 'partial',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment processed successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
