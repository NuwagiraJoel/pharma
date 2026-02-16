<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Return Receipt</title>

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

        .return-header {
            background: #fef2f2;
            padding: 8px;
            margin: 8px 0;
            border: 2px solid #dc2626;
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
        @endphp
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"
            style="margin-bottom: 2px; display: inline-block; vertical-align: middle;">
            <path d="M12 2L2 7V10C2 15.55 5.36 20.74 12 22C18.64 20.74 22 15.55 22 10V7L12 2Z" fill="#dc2626" />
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
    </div>

    <div class="line"></div>

    {{-- RETURN HEADER --}}
    <div class="return-header center">
        <strong style="font-size: 14px; color: #dc2626;">RETURN INVOICE</strong><br>
        <small>RET-{{ $sale->invoice_no }}</small>
    </div>

    @php
    $timezone = \App\Models\Setting::get('timezone', config('app.timezone', 'UTC'));
    $returnDate = $sale->refunded_at ? $sale->refunded_at->setTimezone($timezone) : now()->setTimezone($timezone);
    $originalDate = $sale->created_at->setTimezone($timezone);
    // Always use current system currency for return invoices (not the sale's stored currency)
    $currency = \App\Models\Setting::get('currency', 'USD');
    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    @endphp

    {{-- ORIGINAL INVOICE REFERENCE --}}
    <div class="muted" style="background: #fef2f2; padding: 6px; margin: 6px 0;">
        <strong>Original Invoice:</strong> {{ $sale->invoice_no }}<br>
        <strong>Original Date:</strong> {{ $originalDate->format('d M Y H:i') }}<br>
        <strong>Return Date:</strong> {{ $returnDate->format('d M Y H:i') }}
    </div>

    <div class="line"></div>

    {{-- CUSTOMER INFO --}}
    <div>
        Customer: {{ $sale->customer->name ?? 'Walking Customer' }}<br>
        @if($sale->customer && $sale->customer->phone)
        Phone: {{ $sale->customer->phone }}<br>
        @endif
    </div>

    <div class="line"></div>

    {{-- RETURNED ITEMS --}}
    <table>
        <tr>
            <td colspan="2" style="font-weight: bold; padding-bottom: 4px;">RETURNED ITEMS:</td>
        </tr>
        @foreach($refundedItems as $item)
        @php $batch = $item->batch; @endphp
        <tr>
            <td>
                {{ $item->product->name }}<br>
                <div class="muted">
                    Batch: {{ $batch?->batch_no ?? '-' }} |
                    Exp: {{ $batch?->expiry_date?->format('Y-m-d') ?? '-' }}
                </div>
                {{ $item->refunded_quantity }} × {{ $currencySymbol }}{{ number_format($item->price, 2) }}
            </td>
            <td align="right" style="color: #dc2626;">
                -{{ $currencySymbol }}{{ number_format($item->refund_amount, 2) }}
            </td>
        </tr>
        @endforeach
    </table>

    <div class="line"></div>

    {{-- TOTALS --}}
    <table>
        <tr>
            <td>Items Returned:</td>
            <td align="right">{{ $refundedItems->sum('refunded_quantity') }}</td>
        </tr>
        <tr>
            <td><strong>Total Refund:</strong></td>
            <td align="right" style="color: #dc2626; font-weight: bold; font-size: 14px;">
                -{{ $currencySymbol }}{{ number_format($refundTotal, 2) }}
            </td>
        </tr>
    </table>

    <div class="line"></div>

    {{-- RETURN NOTE --}}
    @if($sale->action_note)
    <div style="margin: 8px 0; padding: 6px; background: #fef2f2; border-left: 3px solid #dc2626;">
        <strong>Return Reason:</strong><br>
        <small>{{ $sale->action_note }}</small>
    </div>
    @endif

    <div class="line"></div>

    <div class="center muted" style="margin-top: 10px;">
        <strong>Stock has been restored to inventory</strong><br>
        This is a system-generated return document.
    </div>

    @if(\App\Models\Setting::get('invoice_footer_text'))
    <div class="center muted" style="margin-top: 10px;">
        {{ \App\Models\Setting::get('invoice_footer_text') }}
    </div>
    @endif

    <div class="no-print" style="margin-top: 20px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #dc2626; color: white; border: none; border-radius: 4px; cursor: pointer;">
            🖨️ Print Return Invoice
        </button>
    </div>

</body>

</html>
