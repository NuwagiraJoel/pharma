<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Refund Invoice</title>

    <style>
        body {
            font-family: DejaVu Sans;
            font-size: 12px;
        }

        h2,
        h4 {
            text-align: center;
            margin: 5px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 6px;
            vertical-align: top;
        }

        th {
            background: #f4f4f4;
        }

        .right {
            text-align: right;
        }

        .muted {
            font-size: 11px;
            color: #555;
        }

        .badge {
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
            color: #fff;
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
    @endphp

    <div style="text-align: center; margin-bottom: 10px;">
        @if($logo && file_exists(storage_path('app/public/' . $logo)))
        <img src="{{ storage_path('app/public/' . $logo) }}"
            style="max-height:70px; max-width:200px; object-fit: contain;">
        @else
        <h2 style="margin: 5px 0;">{{ $companyName }}</h2>
        @endif
        {{-- Branch/Store Name (if different from company name) --}}
        @if($store && $store->name != $companyName)
        <h3 style="font-size: 16px; margin: 5px 0;">{{ $displayName }}</h3>
        @endif
        @if($displayAddress)
        <p style="font-size: 11px; color: #6b7280; margin: 3px 0;">{{ $displayAddress }}</p>
        @endif
        @if($displayPhone)
        <p style="font-size: 11px; color: #6b7280; margin: 3px 0;">Phone: {{ $displayPhone }}</p>
        @endif
    </div>
    <h4>REFUND INVOICE</h4>

    <p>
        Original Invoice: <strong>{{ $sale->invoice_no }}</strong><br>
        Refund Date: {{ now()->format('d M Y H:i') }}<br>
        Processed By: {{ optional($sale->actionBy)->name ?? 'System' }}
    </p>

    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Refund Qty</th>
                <th>Price</th>
                <th>Refund Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($refundedItems as $item)
            @php $batch = $item->batch; @endphp
            <tr>
                <td>
                    <strong>{{ $item->product->name }}</strong>

                    {{-- ✅ BATCH + EXPIRY --}}
                    <div class="muted">
                        Batch: {{ $batch?->batch_no ?? '-' }} |
                        Exp: {{ $batch?->expiry_date?->format('Y-m-d') ?? '-' }} |
                        <span class="badge" style="background: {{ $batch?->expiryColor() ?? '#6b7280' }};">
                            {{ $batch?->expiryBadgeText() ?? 'NO BATCH' }}
                        </span>
                    </div>
                </td>
                <td>{{ $item->refunded_quantity }}</td>
                <td class="right">{{ number_format($item->price, 2) }}</td>
                <td class="right">-{{ number_format($item->refund_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table>
        <tr>
            <th>Total Refunded</th>
            <th class="right">-{{ number_format($refundTotal, 2) }}</th>
        </tr>
    </table>

    @if($sale->action_note)
    <p>
        <strong>Refund Reason:</strong><br>
        {{ $sale->action_note }}
    </p>
    @endif

    <hr>

    {{-- QR CODE --}}
    <div style="text-align: center; margin: 20px 0;">
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data={{ url('/admin/pos/invoice/'.$sale->id) }}"
            style="border: 2px solid #ddd; padding: 5px;">
        <br>
        <small style="color: #666;">Scan for online invoice</small>
    </div>

    @if(\App\Models\Setting::get('invoice_footer_text'))
    <p style="text-align:center; font-size: 11px; color: #666;">
        {{ \App\Models\Setting::get('invoice_footer_text') }}
    </p>
    @endif

    <p style="text-align:center;">
        This is a system-generated refund document.
    </p>

</body>

</html>
