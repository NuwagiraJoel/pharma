<?php

namespace App\Modules\Ecommerce\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    /**
     * Display invoice (HTML view)
     */
    public function show(Order $order)
    {
        // Ensure the order belongs to the authenticated customer
        if ($order->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this order.');
        }

        $order->load(['items', 'prescription', 'coupon']);
        
        $companyName = \App\Models\Setting::get('company_name', 'Pharmacy Care');
        $companyAddress = \App\Models\Setting::get('company_address', '');
        $companyPhone = \App\Models\Setting::get('company_phone', '');
        $companyEmail = \App\Models\Setting::get('company_email', '');
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);

        return view('ecommerce::customer.invoice.show', compact(
            'order',
            'companyName',
            'companyAddress',
            'companyPhone',
            'companyEmail',
            'currencySymbol'
        ));
    }

    /**
     * Generate PDF invoice
     */
    public function pdf(Order $order)
    {
        // Ensure the order belongs to the authenticated customer
        if ($order->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this order.');
        }

        $order->load(['items', 'prescription', 'coupon']);
        
        $companyName = \App\Models\Setting::get('company_name', 'Pharmacy Care');
        $companyAddress = \App\Models\Setting::get('company_address', '');
        $companyPhone = \App\Models\Setting::get('company_phone', '');
        $companyEmail = \App\Models\Setting::get('company_email', '');
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);

        $pdf = Pdf::loadView('ecommerce::customer.invoice.pdf', compact(
            'order',
            'companyName',
            'companyAddress',
            'companyPhone',
            'companyEmail',
            'currencySymbol'
        ))->setPaper('a4');

        return $pdf->download('Invoice-' . $order->order_number . '.pdf');
    }
}

