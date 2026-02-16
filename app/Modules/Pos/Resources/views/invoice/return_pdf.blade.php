<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Return Invoice</title>

    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 12px;
            color: #111;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 3px solid #dc2626;
            padding-bottom: 15px;
        }

        .header h1 {
            color: #dc2626;
            font-size: 24px;
            margin: 5px 0;
            font-weight: bold;
        }

        .header h2 {
            font-size: 18px;
            margin: 5px 0;
            color: #333;
        }

        .info-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .info-box {
            flex: 1;
            padding: 10px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            margin: 0 5px;
        }

        .info-box h3 {
            font-size: 11px;
            color: #6b7280;
            margin: 0 0 5px 0;
            text-transform: uppercase;
        }

        .info-box p {
            margin: 0;
            font-weight: bold;
            font-size: 13px;
        }

        .audit-trail {
            background: #fef2f2;
            border-left: 4px solid #dc2626;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .audit-trail h3 {
            color: #dc2626;
            margin: 0 0 8px 0;
            font-size: 13px;
        }

        .audit-trail p {
            margin: 3px 0;
            font-size: 11px;
            color: #555;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th,
        td {
            border: 1px solid #e5e7eb;
            padding: 10px;
            vertical-align: top;
            text-align: left;
        }

        th {
            background: #f9fafb;
            font-weight: bold;
            font-size: 11px;
            text-transform: uppercase;
            color: #374151;
        }

        .right {
            text-align: right;
        }

        .muted {
            font-size: 10px;
            color: #6b7280;
            margin-top: 4px;
        }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            color: #fff;
        }

        .totals-section {
            margin-top: 20px;
            border-top: 2px solid #e5e7eb;
            padding-top: 15px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 13px;
        }

        .total-row.grand {
            border-top: 2px solid #dc2626;
            margin-top: 10px;
            padding-top: 10px;
            font-size: 16px;
            font-weight: bold;
            color: #dc2626;
        }

        .return-note {
            background: #fef2f2;
            border: 1px solid #fecaca;
            padding: 12px;
            margin-top: 20px;
            border-radius: 4px;
        }

        .return-note h4 {
            color: #dc2626;
            margin: 0 0 8px 0;
            font-size: 12px;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            font-size: 10px;
            color: #6b7280;
        }
    </style>
</head>

<body>

    @php
    // Get store-specific information
    $store = null;
    if ($sale->store_id && \App\Support\MultiStoreHelper::available()) {
        $store = \Modules\MultiStore\Models\Store::find($sale->store_id);
    }
    
    // Get company name (global - Main PMS) and store contact info
    $logo = \App\Services\CentralizedSettingsService::getGlobalLogo();
    $companyName = \App\Services\CentralizedSettingsService::getCompanyName();
    $storeContact = \App\Services\CentralizedSettingsService::getStoreContactInfo();
    
    // Store-specific information
    $displayName = $store ? $store->name : $companyName;
    $displayAddress = $store ? $store->address : $storeContact['address'];
    $displayPhone = $store ? $store->phone : $storeContact['phone'];
    $displayEmail = $store ? $store->email : $storeContact['email'];
    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol(\App\Services\CentralizedSettingsService::getCurrency());
    @endphp

    <div class="header">
        @if($logo && file_exists(storage_path('app/public/' . $logo)))
        <img src="{{ storage_path('app/public/' . $logo) }}"
            style="max-height:60px; max-width:180px; object-fit: contain; margin-bottom: 10px;">
        @else
        <h2>{{ $companyName }}</h2>
        @endif
        {{-- Branch/Store Name (if different from company name) --}}
        @if($store && $store->name != $companyName)
        <h3 style="font-size: 16px; margin: 5px 0;">{{ $displayName }}</h3>
        @endif
        @if($displayAddress)
        <p style="font-size: 10px; color: #6b7280; margin: 3px 0;">{{ $displayAddress }}</p>
        @endif
        @if($displayPhone || $displayEmail)
        <p style="font-size: 10px; color: #6b7280; margin: 3px 0;">
            @if($displayPhone){{ $displayPhone }}@endif
            @if($displayPhone && $displayEmail) | @endif
            @if($displayEmail){{ $displayEmail }}@endif
        </p>
        @endif
        <h1>RETURN INVOICE</h1>
        <p style="font-size: 11px; color: #6b7280; margin-top: 5px;">
            Return Invoice #RET-{{ $sale->invoice_no }}
        </p>
    </div>

    <!-- Audit Trail -->
    <div class="audit-trail">
        <h3>📋 Original Invoice Reference</h3>
        <p><strong>Original Invoice No:</strong> {{ $sale->invoice_no }}</p>
        <p><strong>Original Invoice Date:</strong> {{ $sale->created_at->format('d M Y, h:i A') }}</p>
        <p><strong>Return Processed Date:</strong> {{ $sale->refunded_at ? $sale->refunded_at->format('d M Y, h:i A') : now()->format('d M Y, h:i A') }}</p>
        @if($sale->customer)
        <p><strong>Customer:</strong> {{ $sale->customer->name }}</p>
        @endif
    </div>

    <!-- Customer & Return Info -->
    <div class="info-section">
        <div class="info-box">
            <h3>Customer Information</h3>
            <p>{{ $sale->customer->name ?? 'Walking Customer' }}</p>
            @if($sale->customer && $sale->customer->phone)
            <p style="font-size: 11px; color: #6b7280; margin-top: 3px;">{{ $sale->customer->phone }}</p>
            @endif
        </div>
        <div class="info-box">
            <h3>Return Details</h3>
            <p>Status: {{ ucfirst(str_replace('_', ' ', $sale->status)) }}</p>
            <p style="font-size: 11px; color: #6b7280; margin-top: 3px;">
                Items Returned: {{ $refundedItems->sum('refunded_quantity') }}
            </p>
        </div>
    </div>

    <!-- Returned Items -->
    <table>
        <thead>
            <tr>
                <th style="width: 40%;">Product</th>
                <th style="width: 12%;" class="right">Return Qty</th>
                <th style="width: 15%;" class="right">Unit Price</th>
                <th style="width: 15%;" class="right">Refund Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($refundedItems as $item)
            @php $batch = $item->batch; @endphp
            <tr>
                <td>
                    <strong>{{ $item->product->name }}</strong>
                    @if($item->product->strength)
                    <div class="muted">Strength: {{ $item->product->strength }}</div>
                    @endif
                    <div class="muted">
                        Batch: <strong>{{ $batch?->batch_no ?? '-' }}</strong> |
                        Expiry: <strong>{{ $batch?->expiry_date?->format('Y-m-d') ?? '-' }}</strong>
                        @if($batch)
                        | <span class="badge" style="background: {{ $batch->expiryColor() }};">
                            {{ $batch->expiryBadgeText() }}
                        </span>
                        @endif
                    </div>
                </td>
                <td class="right">{{ $item->refunded_quantity }}</td>
                <td class="right">{{ $currencySymbol }}{{ number_format($item->price, 2) }}</td>
                <td class="right" style="color: #dc2626; font-weight: bold;">
                    -{{ $currencySymbol }}{{ number_format($item->refund_amount, 2) }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Totals -->
    <div class="totals-section">
        <div class="total-row">
            <span>Subtotal (Returned Items):</span>
            <span>{{ $currencySymbol }}{{ number_format($refundTotal, 2) }}</span>
        </div>
        <div class="total-row grand">
            <span>Total Refund Amount:</span>
            <span style="color: #dc2626;">-{{ $currencySymbol }}{{ number_format($refundTotal, 2) }}</span>
        </div>
    </div>

    <!-- Return Note -->
    @if($sale->action_note)
    <div class="return-note">
        <h4>Return Reason / Notes:</h4>
        <p style="font-size: 11px; color: #555; margin: 0;">{{ $sale->action_note }}</p>
    </div>
    @endif

    <!-- Footer -->
    <div class="footer">
        @if(\App\Models\Setting::get('invoice_footer_text'))
        <p>{{ \App\Models\Setting::get('invoice_footer_text') }}</p>
        @endif
        <p style="margin-top: 10px;">
            This is a system-generated return invoice document.<br>
            Stock has been restored to inventory.
        </p>
    </div>

</body>

</html>
