<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Receipt</title>

    <style>
        body {
            width: 80mm;
            font-family: monospace;
            font-size: 12px;
        }

        .center {
            text-align: center;
        }

        .line {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        table {
            width: 100%;
        }

        td {
            padding: 2px 0;
        }

        .muted {
            font-size: 10px;
            color: #444;
        }

        .badge {
            font-weight: bold;
        }

        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body onload="window.print()">

    {{-- SHOP INFO --}}
    <div class="center">
        @php
        // Get store-specific information
        $store = null;
        if ($sale->store_id && \App\Support\MultiStoreHelper::available()) {
        $store = \Modules\MultiStore\Models\Store::find($sale->store_id);
        }

        // Get company name (global - Main PMS) and store contact info
        $companyName = \App\Services\CentralizedSettingsService::getCompanyName();
        $storeContact = \App\Services\CentralizedSettingsService::getStoreContactInfo();

        // Store-specific information
        $displayName = $store ? $store->name : $companyName;
        $displayAddress = $store ? $store->address : $storeContact['address'];
        $displayPhone = $store ? $store->phone : $storeContact['phone'];
        $displayEmail = $store ? $store->email : $storeContact['email'];
        @endphp
        {{-- Small default pharmacy icon for thermal (no custom logo) --}}
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"
            style="margin-bottom: 2px; display: inline-block; vertical-align: middle;">
            <path d="M12 2L2 7V10C2 15.55 5.36 20.74 12 22C18.64 20.74 22 15.55 22 10V7L12 2Z" fill="#4CAF50" />
            <path d="M9 12L11 14L15 10" stroke="white" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" />
        </svg>
        <br>
        {{-- Main PMS Company Name --}}
        <strong>{{ $companyName }}</strong><br>
        {{-- Branch/Store Name (if different from company name) --}}
        @if($store && $store->name != $companyName)
        <strong style="font-size: 11px;">{{ $displayName }}</strong><br>
        @endif
        @if($displayAddress)
        {{ $displayAddress }}<br>
        @endif
        @if($displayPhone)
        Phone: {{ $displayPhone }}
        @endif
        @if($displayEmail)
        @if($displayPhone) | @endif
        Email: {{ $displayEmail }}
        @endif
    </div>

    <div class="line"></div>

    @php
    $timezone = \App\Models\Setting::get('timezone', config('app.timezone', 'UTC'));
    $invoiceDate = $sale->created_at->setTimezone($timezone);
    $currency = $sale->currency ?? \App\Models\Setting::get('currency', 'USD');
    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    @endphp
    {{-- INVOICE INFO --}}
    <div>
        @if($sale->status === 'voided')
        <div class="center"
            style="background: #dc2626; color: white; padding: 4px; margin-bottom: 4px; font-weight: bold;">
            ⚠️ VOIDED INVOICE ⚠️
        </div>
        @endif
        Invoice: {{ $sale->invoice_no }}<br>
        Date: {{ $invoiceDate->format('d M Y H:i') }}<br>
        @if($sale->status === 'voided' && $sale->voided_at)
        Voided: {{ $sale->voided_at->format('d M Y H:i') }}<br>
        @endif
        Cashier: {{ auth()->user()->name ?? 'Admin' }}
    </div>

    @if($sale->status === 'voided')
    <div class="line"></div>
    <div style="font-size: 10px; color: #dc2626; text-align: center; padding: 4px 0;">
        @if($sale->action_note)
        Reason: {{ $sale->action_note }}<br>
        @endif
        @if($sale->actionBy)
        Voided by: {{ $sale->actionBy->name }}
        @endif
    </div>
    @endif

    <div class="line"></div>

    {{-- CUSTOMER INFO --}}
    <div>
        Customer: {{ $sale->customer->name ?? 'Walking Customer' }}<br>
        @if($sale->customer && $sale->customer->phone)
        Phone: {{ $sale->customer->phone }}<br>
        @endif
    </div>

    <div class="line"></div>

    {{-- ITEMS --}}
    <table>
        @foreach($sale->items as $item)
        @php $batch = $item->batch; @endphp
        <tr>
            <td>
                {{ $item->product->name }}<br>

                {{-- ✅ BATCH + EXPIRY (THERMAL SAFE) --}}
                <div class="muted">
                    Batch: {{ $batch?->batch_no ?? '-' }} |
                    Exp: {{ $batch?->expiry_date?->format('Y-m-d') ?? '-' }} |
                    <span class="badge">{{ $batch?->expiryBadgeText() ?? 'NO BATCH' }}</span>
                </div>

                {{ $item->quantity }} × {{ $currencySymbol }}{{ number_format($item->price, 2) }}
            </td>
            <td align="right">
                {{ $currencySymbol }}{{ number_format($item->total, 2) }}
            </td>
        </tr>
        @endforeach
    </table>

    <div class="line"></div>

    {{-- TOTALS --}}
    <table>
        <tr>
            <td>Subtotal</td>
            <td align="right">{{ $currencySymbol }}{{ number_format($sale->subtotal, 2) }}</td>
        </tr>

        @if($sale->discount_amount > 0)
        <tr>
            <td>Discount</td>
            <td align="right">-{{ $currencySymbol }}{{ number_format($sale->discount_amount, 2) }}</td>
        </tr>
        @endif

        @if($sale->vat_amount > 0)
        <tr>
            <td>VAT ({{ number_format($sale->vat_percent ?? 0, 2) }}%)</td>
            <td align="right">{{ $currencySymbol }}{{ number_format($sale->vat_amount, 2) }}</td>
        </tr>
        @endif

        @if($sale->tax_amount > 0)
        <tr>
            <td>GST/Tax ({{ number_format($sale->tax_percent ?? 0, 2) }}%)</td>
            <td align="right">{{ $currencySymbol }}{{ number_format($sale->tax_amount, 2) }}</td>
        </tr>
        @endif

        <tr>
            <td><strong>Total</strong></td>
            <td align="right"><strong>{{ $currencySymbol }}{{ number_format($sale->grand_total, 2) }}</strong></td>
        </tr>

        @if(isset($dueAmount) && $dueAmount > 0)
        <tr>
            <td>Paid Amount</td>
            <td align="right">{{ $currencySymbol }}{{ number_format($paidAmount ?? 0, 2) }}</td>
        </tr>
        <tr>
            <td><strong style="color: #dc2626;">Due Amount</strong></td>
            <td align="right"><strong style="color: #dc2626;">{{ $currencySymbol }}{{ number_format($dueAmount, 2)
                    }}</strong></td>
        </tr>
        @endif
    </table>

    <div class="line"></div>

    <div class="center">
        Paid via: {{ $paymentMethodDisplay ?? strtoupper($sale->payment_method ?? 'CASH') }}
        @if(isset($dueAmount) && $dueAmount > 0)
        <br><small style="color: #dc2626;">Due: {{ $currencySymbol }}{{ number_format($dueAmount, 2) }}</small>
        @endif
    </div>

    <div class="line"></div>

    {{-- QR CODE --}}
    <div class="center" style="margin: 8px 0;">
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=60x60&data={{ url('/admin/pos/invoice/'.$sale->id) }}"
            style="border: 1px solid #000; padding: 2px; width: 60px; height: 60px;">
        <br>
        <small class="muted" style="font-size: 9px;">Scan for online invoice</small>
    </div>

    @php
    $footerText = \App\Services\CentralizedSettingsService::get('invoice_footer_text');
    $invoiceTerms = \App\Services\CentralizedSettingsService::get('invoice_terms');
    @endphp
    
    @if($footerText)
    <div class="center muted" style="margin-top: 10px;">
        {{ $footerText }}
    </div>
    @endif

    @if($invoiceTerms)
    <div class="line"></div>
    <div style="font-size: 9px; color: #444; margin-top: 6px; padding: 4px 0;">
        <strong>Terms & Conditions:</strong><br>
        {{ $invoiceTerms }}
    </div>
    @endif

</body>

</html>
