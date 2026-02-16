<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $sale->invoice_no }}</title>

    <style>
        body {
            font-family: DejaVu Sans;
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            vertical-align: top;
        }

        th {
            background: #f4f4f4;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .muted {
            color: #555;
            font-size: 11px;
            margin-top: 3px;
        }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
            color: #fff;
        }
    </style>
</head>

<body>

    {{-- LOGO --}}
    <div class="center" style="margin-bottom:10px; position: relative;">
        @php
        // Use Global Logo from Default Store (Centralized Settings)
        $logo = \App\Services\CentralizedSettingsService::getGlobalLogo();
        $companyName = \App\Services\CentralizedSettingsService::getCompanyName();
        @endphp
        @if($logo && file_exists(storage_path('app/public/' . $logo)))
        <img src="{{ storage_path('app/public/' . $logo) }}"
            style="max-height:80px; max-width:200px; object-fit: contain;">
        @else
        <div style="font-size: 24px; font-weight: bold;">{{ $companyName }}</div>
        @endif
        @if($sale->status === 'voided')
        <div style="position: absolute; top: 20px; right: 20px; background: #dc2626; color: white; padding: 12px 24px; border-radius: 6px; font-weight: bold; font-size: 18px; transform: rotate(-15deg); box-shadow: 0 4px 12px rgba(0,0,0,0.4); z-index: 10;">
            VOIDED
        </div>
        @endif
    </div>

    @if($sale->status === 'voided')
    <div style="margin: 10px 0; padding: 12px; background: #fee2e2; border: 2px solid #dc2626; border-radius: 6px; text-align: center;">
        <strong style="color: #dc2626; font-size: 16px;">⚠️ THIS INVOICE HAS BEEN VOIDED</strong>
        @if($sale->voided_at)
        <div style="font-size: 12px; color: #991b1b; margin-top: 6px;">
            Voided on: {{ $sale->voided_at->format('Y-m-d H:i') }}
            @if($sale->actionBy)
                by {{ $sale->actionBy->name }}
            @endif
        </div>
        @endif
        @if($sale->action_note)
        <div style="font-size: 12px; color: #991b1b; margin-top: 4px;">
            Reason: {{ $sale->action_note }}
        </div>
        @endif
    </div>
    @endif

    {{-- SHOP INFO --}}
    {{-- Footer Address & Phone from individual store's record --}}
    @php
    // Get store-specific information
    $store = null;
    if ($sale->store_id && \App\Support\MultiStoreHelper::available()) {
        $store = \Modules\MultiStore\Models\Store::find($sale->store_id);
    }
    
    // Get store contact info
    $storeContact = \App\Services\CentralizedSettingsService::getStoreContactInfo();
    
    // Store-specific information
    $displayName = $store ? $store->name : $companyName;
    $displayAddress = $store ? $store->address : $storeContact['address'];
    $displayPhone = $store ? $store->phone : $storeContact['phone'];
    $displayEmail = $store ? $store->email : $storeContact['email'];
    @endphp
    <div class="center">
        {{-- Main PMS Company Name --}}
        <strong>{{ $companyName }}</strong><br>
        {{-- Branch/Store Name (if different from company name) --}}
        @if($store && $store->name != $companyName)
        <strong style="font-size: 14px;">{{ $displayName }}</strong><br>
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

    <hr>

    @php
    // Use centralized settings for timezone and currency
    $timezone = \App\Services\CentralizedSettingsService::getTimezone();
    $invoiceDate = $sale->created_at->setTimezone($timezone);
    $currency = $sale->currency ?? \App\Services\CentralizedSettingsService::getCurrency();
    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    @endphp
    {{-- INVOICE META --}}
    <table>
        <tr>
            <td>
                <strong>Invoice #:</strong> {{ $sale->invoice_no }}<br>
                <strong>Date:</strong> {{ $invoiceDate->format('d M Y H:i') }}<br>
                <strong>Sales Rep:</strong> {{ auth()->user()->name ?? 'Admin' }}
            </td>
            <td class="right">
                <strong>Customer:</strong><br>
                @if($sale->customer_id && $sale->customer)
                    {{ $sale->customer->name }}
                    @if($sale->customer->phone)
                        <br><small style="font-size: 10px; color: #666;">{{ $sale->customer->phone }}</small>
                    @endif
                @else
                    Walking Customer
                @endif
            </td>
        </tr>
    </table>

    {{-- ITEMS --}}
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th class="right">Qty</th>
                <th class="right">Price</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $item)
            @php
            $batch = $item->batch;
            @endphp
            <tr>
                <td>
                    <strong>{{ $item->product->name }}</strong>

                    {{-- ✅ BATCH + EXPIRY (SEPARATE LINE) --}}
                    <div class="muted">
                        Batch: <strong>{{ $batch?->batch_no ?? '-' }}</strong>
                        | Exp: <strong>{{ $batch?->expiry_date?->format('Y-m-d') ?? '-' }}</strong>
                        |
                        <span class="badge" style="background: {{ $batch?->expiryColor() ?? '#6b7280' }};">
                            {{ $batch?->expiryBadgeText() ?? 'NO BATCH' }}
                        </span>
                    </div>
                </td>
                <td class="right">{{ $item->quantity }}</td>
                <td class="right">{{ $currencySymbol }}{{ number_format($item->price, 2) }}</td>
                <td class="right">{{ $currencySymbol }}{{ number_format($item->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- TOTALS --}}
    <table>
        <tr>
            <td class="right">Subtotal</td>
            <td class="right">{{ $currencySymbol }}{{ number_format($sale->subtotal, 2) }}</td>
        </tr>

        @if($sale->discount_amount > 0)
        <tr>
            <td class="right">Discount</td>
            <td class="right">-{{ $currencySymbol }}{{ number_format($sale->discount_amount, 2) }}</td>
        </tr>
        @endif

        @if($sale->vat_amount > 0)
        <tr>
            <td class="right">VAT ({{ number_format($sale->vat_percent ?? 0, 2) }}%)</td>
            <td class="right">{{ $currencySymbol }}{{ number_format($sale->vat_amount, 2) }}</td>
        </tr>
        @endif

        @if($sale->tax_amount > 0)
        <tr>
            <td class="right">GST/Tax ({{ number_format($sale->tax_percent ?? 0, 2) }}%)</td>
            <td class="right">{{ $currencySymbol }}{{ number_format($sale->tax_amount, 2) }}</td>
        </tr>
        @endif

        <tr>
            <th class="right">Grand Total</th>
            <th class="right">{{ $currencySymbol }}{{ number_format($sale->grand_total, 2) }}</th>
        </tr>

        @if(isset($dueAmount) && $dueAmount > 0)
        <tr>
            <td class="right">Paid Amount</td>
            <td class="right">{{ $currencySymbol }}{{ number_format($paidAmount ?? 0, 2) }}</td>
        </tr>
        <tr>
            <th class="right" style="color: #dc2626;">Due Amount</th>
            <th class="right" style="color: #dc2626;">{{ $currencySymbol }}{{ number_format($dueAmount, 2) }}</th>
        </tr>
        @endif
    </table>

    <br>

    <strong>Payment Method:</strong> {{ $paymentMethodDisplay ?? strtoupper($sale->payment_method ?? 'CASH') }}
    @if(isset($dueAmount) && $dueAmount > 0)
    <br><strong>Payment Status:</strong> <span style="color: #dc2626;">Partial Payment (Due: {{ $currencySymbol }}{{
        number_format($dueAmount, 2) }})</span>
    @endif

    <br><br>

    {{-- QR CODE --}}
    <div class="center" style="margin: 20px 0;">
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data={{ url('/admin/pos/invoice/'.$sale->id) }}"
            style="border: 2px solid #ddd; padding: 5px;">
        <br>
        <small style="color: #666;">Scan for online invoice</small>
    </div>

    <br>

    @php
    $footerText = \App\Services\CentralizedSettingsService::get('invoice_footer_text');
    $invoiceTerms = \App\Services\CentralizedSettingsService::get('invoice_terms');
    @endphp
    @if($footerText)
    <div class="center" style="font-size: 11px; color: #666;">
        {{ $footerText }}
    </div>
    <br>
    @endif

    @if($invoiceTerms)
    <div style="font-size: 10px; color: #666; margin-top: 10px;">
        <strong>Terms & Conditions:</strong><br>
        {{ $invoiceTerms }}
    </div>
    <br>
    @endif

    <div class="center">
        Thank you for your business 🙏
    </div>

</body>

</html>
