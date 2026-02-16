<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Purchase Invoice #{{ $purchase->invoice_no }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            color: #111;
        }

        .row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        th,
        td {
            padding: 10px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            vertical-align: top;
        }

        .muted {
            color: #6b7280;
            font-size: 12px;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: bold;
            color: #fff;
        }

        .totals {
            margin-top: 12px;
            max-width: 320px;
            margin-left: auto;
        }

        .totals .line {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
        }

        .grand {
            font-weight: bold;
            font-size: 16px;
        }

        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="row">
        <div>
            @php
            $logo = \App\Models\Setting::where('key', 'company_logo')->value('value');
            $companyName = \App\Models\Setting::get('company_name', config('app.name', 'Pharmacy'));
            $currency = \App\Models\Setting::get('currency', 'USD');
            $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
            @endphp
            @if($logo && file_exists(storage_path('app/public/' . $logo)))
            <img src="{{ asset('storage/' . $logo) }}" alt="Logo"
                style="max-height:60px; max-width:200px; object-fit: contain; margin-bottom: 10px;">
            @else
            <h2 style="margin:0;">{{ $companyName }}</h2>
            @endif
            <h2 style="margin:0;">PURCHASE INVOICE</h2>
            <div class="muted">Invoice No: <strong>{{ $purchase->invoice_no }}</strong></div>
            <div class="muted">Date: {{ $purchase->purchase_date->format('Y-m-d') }}</div>
            <div style="margin-top: 10px; font-size: 12px; color: #6b7280;">
                <strong>{{ $companyName }}</strong><br>
                @if(\App\Models\Setting::get('company_address'))
                {{ \App\Models\Setting::get('company_address') }}<br>
                @endif
                @if(\App\Models\Setting::get('company_phone'))
                Phone: {{ \App\Models\Setting::get('company_phone') }}
                @endif
                @if(\App\Models\Setting::get('company_email'))
                @if(\App\Models\Setting::get('company_phone')) | @endif
                Email: {{ \App\Models\Setting::get('company_email') }}
                @endif
            </div>
        </div>

        <div class="card">
            <div style="font-weight:bold; margin-bottom:6px;">Vendor Information</div>
            <div class="muted"><strong>{{ $purchase->vendor->name }}</strong></div>
            @if($purchase->vendor->phone)
            <div class="muted">Phone: {{ $purchase->vendor->phone }}</div>
            @endif
            @if($purchase->vendor->email)
            <div class="muted">Email: {{ $purchase->vendor->email }}</div>
            @endif
            @if($purchase->vendor->address)
            <div class="muted">{{ $purchase->vendor->address }}</div>
            @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:40%;">Product</th>
                <th style="width:15%;">Batch No</th>
                <th style="width:12%;">Expiry Date</th>
                <th style="width:8%;">Qty</th>
                <th style="width:8%;">Returned</th>
                <th style="width:10%;">Price</th>
                <th style="width:10%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($purchase->items as $item)
            @php
            $batch = $item->batch;
            $badgeColor = $batch ? $batch->expiryColor() : '#6b7280';
            $badgeText = $batch ? $batch->expiryBadgeText() : 'NO BATCH';
            @endphp
            <tr>
                <td>
                    <div style="font-weight:bold;">{{ $item->product?->name ?? 'Unknown Product' }}</div>
                    @if($item->product?->strength)
                    <div class="muted">Strength: {{ $item->product->strength }}</div>
                    @endif
                </td>
                <td>{{ $item->batch_no }}</td>
                <td>{{ $item->expiry_date->format('Y-m-d') }}</td>
                <td>{{ $item->quantity }}</td>
                <td>
                    @if($item->returned_quantity > 0)
                        <span style="color: #dc2626;">{{ $item->returned_quantity }}</span>
                    @else
                        0
                    @endif
                </td>
                <td>{{ $currencySymbol }}{{ number_format($item->purchase_price, 2) }}</td>
                <td>{{ $currencySymbol }}{{ number_format($item->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="line"><span>Subtotal</span><span>{{ $currencySymbol }}{{ number_format($purchase->subtotal, 2) }}</span>
        </div>
        @if($purchase->tax_amount > 0)
        <div class="line"><span>Tax ({{ number_format($purchase->tax_percent ?? 0, 2) }}%)</span><span>{{ $currencySymbol
                }}{{ number_format($purchase->tax_amount, 2) }}</span></div>
        @endif
        @if($purchase->discount_amount > 0)
        <div class="line"><span>Discount</span><span>{{ $currencySymbol }}{{ number_format($purchase->discount_amount, 2)
                }}</span></div>
        @endif
        <div class="line grand"><span>Grand Total</span><span>{{ $currencySymbol }}{{ number_format($purchase->grand_total,
                2) }}</span></div>
        @if($purchase->paid_amount > 0)
        <div class="line"><span>Paid Amount</span><span>{{ $currencySymbol }}{{ number_format($purchase->paid_amount, 2)
                }}</span></div>
        @php
        $dueAmount = $purchase->grand_total - ($purchase->paid_amount ?? 0);
        @endphp
        @if($dueAmount > 0)
        <div class="line" style="color: #dc2626; font-weight:bold;"><span>Due Amount</span><span>{{ $currencySymbol }}{{
                number_format($dueAmount, 2) }}</span></div>
        @endif
        @endif
    </div>

    @if($purchase->notes)
    <div style="margin-top: 20px; padding: 10px; background: #f9fafb; border-radius: 4px;">
        <strong>Notes:</strong><br>
        <div style="font-size: 11px; color: #555; margin-top: 4px;">{{ $purchase->notes }}</div>
    </div>
    @endif

    @if($purchase->returned_at)
    <div style="margin-top: 20px; padding: 10px; background: #fef2f2; border-left: 4px solid #dc2626; border-radius: 4px;">
        <strong style="color: #dc2626;">Return Information</strong><br>
        <div style="font-size: 11px; color: #555; margin-top: 4px;">
            Returned on: {{ $purchase->returned_at->format('Y-m-d H:i') }}<br>
            @if($purchase->returnedBy)
            Returned by: {{ $purchase->returnedBy->name }}<br>
            @endif
            @if($purchase->return_note)
            Return Note: {{ $purchase->return_note }}
            @endif
        </div>
    </div>
    @endif

    <div class="no-print" style="margin-top:18px; display: flex; gap: 10px; align-items: center;">
        <a href="{{ route('dashboard') }}"
            style="padding: 8px 16px; background: #6b7280; color: white; text-decoration: none; border-radius: 4px; font-weight: 500;">
            ← Return to Dashboard
        </a>
        <a href="{{ route('admin.purchase.pdf', $purchase->id) }}"
            style="padding: 8px 16px; background: #dc2626; color: white; text-decoration: none; border-radius: 4px; font-weight: 500;">
            📄 Download PDF
        </a>
        <button onclick="window.print()"
            style="padding: 8px 16px; background: #2563eb; color: white; border: none; border-radius: 4px; font-weight: 500; cursor: pointer;">
            🖨️ Print
        </button>
    </div>

</body>

</html>

