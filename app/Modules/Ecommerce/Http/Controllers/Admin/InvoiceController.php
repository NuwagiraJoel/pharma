<?php

namespace App\Modules\Ecommerce\Http\Controllers\Admin;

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
        $order->load(['items', 'user', 'prescription', 'coupon']);
        
        $companyName = \App\Models\Setting::get('company_name', 'Pharmacy Care');
        $companyAddress = \App\Models\Setting::get('company_address', '');
        $companyPhone = \App\Models\Setting::get('company_phone', '');
        $companyEmail = \App\Models\Setting::get('company_email', '');
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);

        return view('ecommerce::admin.invoice.show', compact(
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
        $order->load(['items', 'user', 'prescription', 'coupon']);
        
        $companyName = \App\Models\Setting::get('company_name', 'Pharmacy Care');
        $companyAddress = \App\Models\Setting::get('company_address', '');
        $companyPhone = \App\Models\Setting::get('company_phone', '');
        $companyEmail = \App\Models\Setting::get('company_email', '');
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);

        $pdf = Pdf::loadView('ecommerce::admin.invoice.pdf', compact(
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

