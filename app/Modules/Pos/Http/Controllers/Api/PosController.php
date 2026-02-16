<?php

namespace App\Modules\Pos\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

use App\Modules\Pos\Models\Product;
use App\Modules\Pos\Models\ProductBatch;
use App\Modules\Pos\Models\Sale;
use App\Modules\Pos\Models\SaleItem;
use App\Modules\Pos\Models\Payment;
use App\Modules\Pos\Models\Customer;
use App\Modules\Pos\Models\CustomerPayment;
use App\Models\Setting;
use App\Models\CashStore;
use App\Events\TransactionEvent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Event;

class PosController extends Controller
{
    /**
     * Store a POS sale (BATCH SAFE)
     */
    public function store(Request $request)
    {
        // Normalize empty frontend values
        $request->merge([
            'discount_type'  => $request->discount_type ?: null,
            'discount_value' => is_numeric($request->discount_value) ? $request->discount_value : 0,
            'vat_percent'    => is_numeric($request->vat_percent) ? $request->vat_percent : 0,
            'tax_percent'    => is_numeric($request->tax_percent) ? $request->tax_percent : 0,
        ]);

        // Validation
        $request->validate([
            'items'                  => 'required|array|min:1',
            'items.*.id'             => 'required|exists:products,id',
            'items.*.batch_id'       => 'required|exists:product_batches,id',
            'items.*.qty'            => 'required|integer|min:1',

            'discount_type'          => 'nullable|in:fixed,percent',
            'discount_value'         => 'nullable|numeric|min:0',
            'vat_percent'            => 'nullable|numeric|min:0',
            'tax_percent'            => 'nullable|numeric|min:0',

            'payment_method'         => 'required|in:cash,card,mfs,split,due',
            'cash_amount'            => 'nullable|numeric|min:0',
            'card_amount'            => 'nullable|numeric|min:0',
            'mfs_amount'             => 'nullable|numeric|min:0',
            'due_amount'             => 'nullable|numeric|min:0',
            'paid_amount'            => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {
            /* -----------------------------------
             | 1. Calculate subtotal (batch safe)
             ----------------------------------- */
            $subtotal = 0;

            foreach ($request->items as $row) {

                $product = Product::lockForUpdate()->findOrFail($row['id']);
                $batch   = ProductBatch::lockForUpdate()->findOrFail($row['batch_id']);

                if ((int) $batch->product_id !== (int) $product->id) {
                    throw new \Exception('Batch does not belong to product.');
                }

                if ($batch->stock < $row['qty']) {
                    throw new \Exception(
                        "Insufficient batch stock for {$product->name} (Batch {$batch->batch_no})"
                    );
                }

                $subtotal += $product->price * $row['qty'];
            }

            /* -----------------------------------
             | 2. Discount
             ----------------------------------- */
            $discountAmount = 0;

            if ($request->discount_type === 'percent') {
                $discountAmount = ($subtotal * $request->discount_value) / 100;
            } elseif ($request->discount_type === 'fixed') {
                $discountAmount = $request->discount_value;
            }

            $discountAmount = min($discountAmount, $subtotal);

            /* -----------------------------------
             | 3. VAT
             ----------------------------------- */
            $vatAmount = (($subtotal - $discountAmount) * $request->vat_percent) / 100;

            /* -----------------------------------
             | 4. Tax/GST
             ----------------------------------- */
            $taxAmount = (($subtotal - $discountAmount) * $request->tax_percent) / 100;

            /* -----------------------------------
             | 5. Grand total
             ----------------------------------- */
            $grandTotal = ($subtotal - $discountAmount) + $vatAmount + $taxAmount;

            /* -----------------------------------
             | 6. Create sale
             ----------------------------------- */
            // Get currency from settings
            $currency = Setting::get('currency', 'USD');

            $sale = Sale::create([
                'invoice_no'      => 'INV-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6)),
                'customer_id'     => !empty($request->customer_id) ? $request->customer_id : null,
                'store_id'        => $request->store_id ?? null, // For multi-store support
                'subtotal'        => $subtotal,

                'discount_type'   => $request->discount_type,
                'discount_value'  => $request->discount_value,
                'discount_amount' => $discountAmount,

                'vat_percent'     => $request->vat_percent,
                'vat_amount'      => $vatAmount,
                'tax_percent'     => $request->tax_percent,
                'tax_amount'      => $taxAmount,

                'grand_total'     => $grandTotal,
                'currency'        => $currency,
                'payment_method'  => $request->payment_method, // Store payment method in sale record
                'status'          => 'completed',
            ]);

            /* -----------------------------------
             | 6. Sale items + stock deduction
             ----------------------------------- */
            foreach ($request->items as $row) {

                $product = Product::lockForUpdate()->findOrFail($row['id']);
                $batch   = ProductBatch::lockForUpdate()->findOrFail($row['batch_id']);

                SaleItem::create([
                    'sale_id'    => $sale->id,
                    'product_id' => $product->id,
                    'batch_id'   => $batch->id,   // ✅ CRITICAL
                    'price'      => $product->price,
                    'quantity'   => $row['qty'],
                    'total'      => $product->price * $row['qty'],
                ]);

                // Deduct stock
                $batch->decrement('stock', $row['qty']);
                $product->decrement('stock', $row['qty']);
            }

            /* -----------------------------------
             | 7. Payments & Cash Store Integration
             ----------------------------------- */
            $cashStore = CashStore::getInstance();
            
            // Get authenticated user ID - ensure we have a user
            $userId = Auth::id();
            if (!$userId) {
                // Fallback: try to get user from session if Auth doesn't work
                $userId = $request->user()?->id;
            }
            
            if (!$userId) {
                throw new \Exception('User authentication required. Please log in and try again.');
            }

            if ($request->payment_method === 'cash') {
                Payment::create([
                    'sale_id' => $sale->id,
                    'method'  => 'cash',
                    'amount'  => $grandTotal,
                    'status'  => 'paid',
                ]);

                // Add to cash store
                $cashStore->addBalance(
                    'store_cash',
                    $grandTotal,
                    "Sale: {$sale->invoice_no}",
                    Sale::class,
                    $sale->id,
                    $userId
                );
            }

            if ($request->payment_method === 'card') {
                Payment::create([
                    'sale_id' => $sale->id,
                    'method'  => 'card',
                    'amount'  => $grandTotal,
                    'status'  => 'paid',
                    'reference' => $request->transaction_id ?? null,
                ]);

                // Add to bank balance
                $cashStore->addBalance(
                    'bank',
                    $grandTotal,
                    "Sale: {$sale->invoice_no}",
                    Sale::class,
                    $sale->id,
                    $userId
                );
            }

            if ($request->payment_method === 'mfs') {
                Payment::create([
                    'sale_id' => $sale->id,
                    'method'  => 'mfs',
                    'amount'  => $grandTotal,
                    'status'  => 'paid',
                    'reference' => $request->transaction_id ?? null,
                ]);

                // Add to MFS balance
                $cashStore->addBalance(
                    'mfs',
                    $grandTotal,
                    "Sale: {$sale->invoice_no}",
                    Sale::class,
                    $sale->id,
                    $userId
                );
            }

            if ($request->payment_method === 'split') {
                if (($request->cash_amount + $request->card_amount) != $grandTotal) {
                    throw new \Exception('Split payment total mismatch.');
                }

                if ($request->cash_amount > 0) {
                    Payment::create([
                        'sale_id' => $sale->id,
                        'method'  => 'cash',
                        'amount'  => $request->cash_amount,
                        'status'  => 'paid',
                    ]);

                    // Add cash portion to store cash
                    $cashStore->addBalance(
                        'store_cash',
                        $request->cash_amount,
                        "Sale: {$sale->invoice_no} (Split Payment)",
                        Sale::class,
                        $sale->id,
                        $userId
                    );
                }

                if ($request->card_amount > 0) {
                    Payment::create([
                        'sale_id' => $sale->id,
                        'method'  => 'card',
                        'amount'  => $request->card_amount,
                        'status'  => 'paid',
                        'reference' => $request->transaction_id ?? null,
                    ]);

                    // Add card portion to bank balance
                    $cashStore->addBalance(
                        'bank',
                        $request->card_amount,
                        "Sale: {$sale->invoice_no} (Split Payment)",
                        Sale::class,
                        $sale->id,
                        $userId
                    );
                }
            }

            // Handle due payment
            if ($request->payment_method === 'due') {
                if (!$request->customer_id) {
                    throw new \Exception('Customer is required for due payment.');
                }

                $customer = Customer::findOrFail($request->customer_id);
                $paidAmount = $request->paid_amount ?? 0;
                $dueAmount = $grandTotal - $paidAmount;

                if ($dueAmount <= 0) {
                    throw new \Exception('Due amount must be greater than zero. Use full payment instead.');
                }

                // Create payment record for paid amount (if any)
                if ($paidAmount > 0) {
                    Payment::create([
                        'sale_id' => $sale->id,
                        'method'  => 'cash',
                        'amount'  => $paidAmount,
                        'status'  => 'paid',
                    ]);

                    // Add paid amount to cash store
                    $cashStore->addBalance(
                        'store_cash',
                        $paidAmount,
                        "Sale: {$sale->invoice_no} (Partial Payment)",
                        Sale::class,
                        $sale->id,
                        $userId
                    );
                }

                // Update customer due amount
                $customer->increment('due_amount', $dueAmount);

                // Create customer payment record
                CustomerPayment::create([
                    'customer_id' => $customer->id,
                    'sale_id' => $sale->id,
                    'amount' => $dueAmount,
                    'type' => 'sale_payment',
                    'payment_method' => 'due',
                    'notes' => 'Sale invoice: ' . $sale->invoice_no . ($paidAmount > 0 ? ' (Partial payment: ' . number_format($paidAmount, 2) . ')' : ' (Full due)'),
                    'created_by' => $userId,
                ]);
            }

            // Fire TransactionEvent for accounting hooks
            Event::dispatch(new TransactionEvent(
                type: 'sale',
                amount: $grandTotal,
                currency: $currency,
                storeId: $request->store_id ?? null,
                referenceType: Sale::class,
                referenceId: $sale->id,
                metadata: [
                    'invoice_no' => $sale->invoice_no,
                    'payment_method' => $request->payment_method,
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'vat_amount' => $vatAmount,
                    'tax_amount' => $taxAmount,
                ]
            ));

            DB::commit();

            return response()->json([
                'success'    => true,
                'sale_id'    => $sale->id,
                'invoice_no' => $sale->invoice_no,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('POS Sale Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'POS sale failed. Please check your input and try again.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}

