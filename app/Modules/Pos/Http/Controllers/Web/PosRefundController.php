<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Sale;
use App\Modules\Pos\Models\Payment;
use App\Modules\Pos\Models\ProductBatch;
use App\Modules\Pos\Models\Product;
use App\Models\CashStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PosRefundController extends Controller
{
    /**
     * Show void form or void details
     */
    public function showVoid(Sale $sale)
    {
        $sale->load(['customer', 'items.product', 'items.batch', 'actionBy']);
        
        // If already voided, show void details
        if ($sale->status === 'voided') {
            return view('pos::sales.void-details', compact('sale'));
        }
        
        // If not voided, show void form
        if ($sale->status !== 'completed') {
            return redirect()->route('admin.pos.sales.index')
                ->with('error', 'Sale cannot be voided. Only completed sales can be voided.');
        }
        
        return view('pos::sales.void-form', compact('sale'));
    }

    /**
     * VOID SALE (no money returned)
     */
    public function void(Request $request, Sale $sale)
    {
        $request->validate([
            'note' => 'required|string|min:5',
        ]);

        if ($sale->status !== 'completed') {
            return back()->with('error', 'Sale cannot be voided');
        }

        DB::transaction(function () use ($sale, $request) {
            // Restore stock for all items
            foreach ($sale->items as $item) {
                if ($item->batch_id) {
                    ProductBatch::where('id', $item->batch_id)
                        ->increment('stock', $item->quantity);
                }
                // Also restore product stock
                if ($item->product_id) {
                    Product::where('id', $item->product_id)
                        ->increment('stock', $item->quantity);
                }
            }

            // Deduct from cash store based on original payment method
            $cashStore = CashStore::getInstance();
            $payments = Payment::where('sale_id', $sale->id)
                ->where('status', 'paid')
                ->get();

            foreach ($payments as $payment) {
                $storeMethod = match ($payment->method) {
                    'cash' => 'store_cash',
                    'card' => 'bank',
                    'mfs' => 'mfs',
                    default => null,
                };

                if ($storeMethod && $payment->amount > 0) {
                    try {
                        $cashStore->deductBalance(
                            $storeMethod,
                            $payment->amount,
                            "Void Sale: {$sale->invoice_no}",
                            Sale::class,
                            $sale->id,
                            Auth::id()
                        );
                    } catch (\Exception $e) {
                        // Log but don't fail the void if cash store balance is insufficient
                        Log::warning('Cash store deduction failed for void: ' . $e->getMessage());
                    }
                }
            }

            // Update payment status
            Payment::where('sale_id', $sale->id)->update([
                'status'    => 'voided',
                'voided_at' => now(),
            ]);

            // Update sale status
            $sale->update([
                'status'      => 'voided',
                'voided_at'   => now(),
                'action_note' => $request->note,
                'action_by'   => Auth::id(),
            ]);
        });

        return back()->with('success', 'Sale voided successfully');
    }

    /**
     * FULL REFUND
     */
    public function refund(Request $request, Sale $sale)
    {
        $request->validate([
            'note' => 'required|string|min:5',
        ]);

        if ($sale->status !== 'completed') {
            return back()->with('error', 'Sale cannot be refunded');
        }

        DB::transaction(function () use ($sale, $request) {

            foreach ($sale->items as $item) {
                if ($item->batch_id) {
                    ProductBatch::where('id', $item->batch_id)
                        ->increment('stock', $item->quantity);
                }

                $item->update([
                    'refunded_quantity' => $item->quantity,
                    'refund_amount'     => $item->total,
                ]);
            }

            Payment::where('sale_id', $sale->id)->update([
                'status'      => 'refunded',
                'refunded_at' => now(),
            ]);

            // Deduct from cash store based on original payment method
            $cashStore = CashStore::getInstance();
            $payments = Payment::where('sale_id', $sale->id)
                ->where('status', 'refunded')
                ->get();

            foreach ($payments as $payment) {
                $storeMethod = match ($payment->method) {
                    'cash' => 'store_cash',
                    'card' => 'bank',
                    'mfs' => 'mfs',
                    default => null,
                };

                if ($storeMethod && $payment->amount > 0) {
                    try {
                        $cashStore->deductBalance(
                            $storeMethod,
                            $payment->amount,
                            "Refund: {$sale->invoice_no}",
                            Sale::class,
                            $sale->id,
                            Auth::id()
                        );
                    } catch (\Exception $e) {
                        // Log but don't fail the refund if cash store balance is insufficient
                        Log::warning('Cash store deduction failed for refund: ' . $e->getMessage());
                    }
                }
            }

            $sale->update([
                'status'      => 'refunded',
                'refunded_at' => now(),
                'action_note' => $request->note,
                'action_by'   => Auth::id(),
            ]);
        });

        return back()->with('success', 'Sale fully refunded');
    }

    /**
     * PARTIAL REFUND (BATCH SAFE)
     */
    public function partialRefund(Request $request, Sale $sale)
    {
        $request->validate([
            'items'       => 'required|array|min:1',
            'items.*.id'  => 'required|exists:sale_items,id',
            'items.*.qty' => 'required|integer|min:1',
            'note'        => 'required|string|min:5',
        ]);

        if (!in_array($sale->status, ['completed', 'partially_refunded'])) {
            return back()->with('error', 'Sale not eligible for partial refund');
        }

        DB::transaction(function () use ($sale, $request) {

            $refundTotal = 0;

            foreach ($request->items as $row) {

                $item = $sale->items()
                    ->where('id', $row['id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $availableQty = $item->quantity - $item->refunded_quantity;

                if ($row['qty'] > $availableQty) {
                    throw new \Exception('Invalid refund quantity');
                }

                $refundAmount = $row['qty'] * $item->price;

                $item->update([
                    'refunded_quantity' => $item->refunded_quantity + $row['qty'],
                    'refund_amount'     => $item->refund_amount + $refundAmount,
                ]);

                if ($item->batch_id) {
                    ProductBatch::where('id', $item->batch_id)
                        ->increment('stock', $row['qty']);
                }

                $refundTotal += $refundAmount;
            }

            Payment::create([
                'sale_id'     => $sale->id,
                'method'      => 'refund',
                'amount'      => -$refundTotal,
                'status'      => 'refunded',
                'refunded_at' => now(),
            ]);

            // Deduct from cash store based on original payment method
            $cashStore = CashStore::getInstance();
            $originalPayments = Payment::where('sale_id', $sale->id)
                ->where('status', 'paid')
                ->get();

            // Calculate proportional refund for each payment method
            $totalPaid = $originalPayments->sum('amount');
            if ($totalPaid > 0) {
                foreach ($originalPayments as $originalPayment) {
                    $proportion = $originalPayment->amount / $totalPaid;
                    $refundAmount = $refundTotal * $proportion;

                    $storeMethod = match ($originalPayment->method) {
                        'cash' => 'store_cash',
                        'card' => 'bank',
                        'mfs' => 'mfs',
                        default => null,
                    };

                    if ($storeMethod && $refundAmount > 0) {
                        try {
                            $cashStore->deductBalance(
                                $storeMethod,
                                $refundAmount,
                                "Partial Refund: {$sale->invoice_no}",
                                Sale::class,
                                $sale->id,
                                Auth::id()
                            );
                        } catch (\Exception $e) {
                            Log::warning('Cash store deduction failed for partial refund: ' . $e->getMessage());
                        }
                    }
                }
            }

            $sale->update([
                'status'      => 'partially_refunded',
                'action_note' => $request->note,
                'action_by'   => Auth::id(),
            ]);
        });

        return back()->with('success', 'Partial refund completed');
    }
}
