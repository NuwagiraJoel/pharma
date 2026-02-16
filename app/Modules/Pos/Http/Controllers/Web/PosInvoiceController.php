<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Sale;
use Barryvdh\DomPDF\Facade\Pdf;

class PosInvoiceController extends Controller
{
    /**
     * Thermal receipt (80mm)
     */
    public function show(Sale $sale)
    {
        $sale->load(['items.product', 'items.batch', 'payments', 'customer', 'actionBy']);

        // Get customer payment for this sale (if due payment)
        $customerPayment = \App\Modules\Pos\Models\CustomerPayment::where('sale_id', $sale->id)
            ->where('type', 'sale_payment')
            ->first();

        $paidAmount = $sale->payments->sum('amount');
        $dueAmount = $sale->grand_total - $paidAmount;

        // Get payment method display text
        $paymentMethodDisplay = $this->getPaymentMethodDisplay($sale);

        return view('pos::invoice.show', compact('sale', 'customerPayment', 'paidAmount', 'dueAmount', 'paymentMethodDisplay'));
    }

    /**
     * PDF Invoice (A4)
     */
    public function pdf(Sale $sale)
    {
        $sale->load(['items.product', 'items.batch', 'payments', 'customer', 'actionBy']);

        // Get customer payment for this sale (if due payment)
        $customerPayment = \App\Modules\Pos\Models\CustomerPayment::where('sale_id', $sale->id)
            ->where('type', 'sale_payment')
            ->first();

        $paidAmount = $sale->payments->sum('amount');
        $dueAmount = $sale->grand_total - $paidAmount;

        // Get payment method display text
        $paymentMethodDisplay = $this->getPaymentMethodDisplay($sale);

        $pdf = Pdf::loadView('pos::invoice.pdf', compact('sale', 'customerPayment', 'paidAmount', 'dueAmount', 'paymentMethodDisplay'))
            ->setPaper('a4');

        return $pdf->download('Invoice-' . $sale->invoice_no . '.pdf');
    }

    /**
     * Thermal receipt (80mm) - View
     */
    public function thermal(Sale $sale)
    {
        $sale->load(['items.product', 'items.batch', 'payments', 'customer', 'actionBy']);

        // Get customer payment for this sale (if due payment)
        $customerPayment = \App\Modules\Pos\Models\CustomerPayment::where('sale_id', $sale->id)
            ->where('type', 'sale_payment')
            ->first();

        $paidAmount = $sale->payments->sum('amount');
        $dueAmount = $sale->grand_total - $paidAmount;

        // Get payment method display text
        $paymentMethodDisplay = $this->getPaymentMethodDisplay($sale);

        return view('pos::invoice.thermal', compact('sale', 'customerPayment', 'paidAmount', 'dueAmount', 'paymentMethodDisplay'));
    }

    /**
     * Get payment method display text
     */
    private function getPaymentMethodDisplay(Sale $sale): string
    {
        // If payment_method is stored in sale, use it (for new sales)
        if ($sale->payment_method) {
            // For split payments, show the actual methods used
            if ($sale->payment_method === 'split') {
                $methods = $sale->payments()
                    ->where('status', 'paid')
                    ->whereIn('method', ['cash', 'card', 'mfs'])
                    ->pluck('method')
                    ->unique()
                    ->map(fn($m) => strtoupper($m))
                    ->implode(' + ');
                
                return $methods ?: 'SPLIT';
            }
            
            return strtoupper($sale->payment_method);
        }

        // Fallback: get from payments (for old sales that don't have payment_method stored)
        $methods = $sale->payments()
            ->where('status', 'paid')
            ->whereIn('method', ['cash', 'card', 'mfs'])
            ->pluck('method')
            ->unique()
            ->map(fn($m) => strtoupper($m))
            ->toArray();

        if (count($methods) > 1) {
            return implode(' + ', $methods);
        }

        return strtoupper($methods[0] ?? 'CASH');
    }

    /**
     * PDF Return Invoice (A4) - Enhanced
     */
    public function refundPdf(Sale $sale)
    {
        // Sale is resolved via route model binding with StoreScope bypassed
        // (see Sale::resolveRouteBinding method)

        if (!in_array($sale->status, ['refunded', 'partially_refunded'])) {
            abort(404, 'This sale is not refunded or partially refunded.');
        }

        $sale->load(['items.product', 'items.batch', 'customer']);

        $refundedItems = $sale->items
            ->where('refunded_quantity', '>', 0);

        if ($refundedItems->isEmpty()) {
            abort(404, 'No refunded items found for this sale.');
        }

        $refundTotal = $refundedItems->sum('refund_amount');

        $pdf = Pdf::loadView(
            'pos::invoice.return_pdf',
            compact('sale', 'refundedItems', 'refundTotal')
        )->setPaper('a4');

        return $pdf->download(
            'RETURN-INVOICE-' . $sale->invoice_no . '.pdf'
        );
    }

    /**
     * Thermal Return Invoice (80mm)
     */
    public function returnThermal(Sale $sale)
    {
        // Sale is resolved via route model binding with StoreScope bypassed
        // (see Sale::resolveRouteBinding method)

        if (!in_array($sale->status, ['refunded', 'partially_refunded'])) {
            abort(404, 'This sale is not refunded or partially refunded.');
        }

        $sale->load(['items.product', 'items.batch', 'customer']);

        $refundedItems = $sale->items
            ->where('refunded_quantity', '>', 0);

        if ($refundedItems->isEmpty()) {
            abort(404, 'No refunded items found for this sale.');
        }

        $refundTotal = $refundedItems->sum('refund_amount');

        return view('pos::invoice.return_thermal', compact('sale', 'refundedItems', 'refundTotal'));
    }
}
