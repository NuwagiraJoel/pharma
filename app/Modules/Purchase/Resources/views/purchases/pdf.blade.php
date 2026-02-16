<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Purchase Invoice - {{ $purchase->invoice_no }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
        }

        .info-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }

        .info-box {
            width: 48%;
        }

        .info-box h3 {
            margin-top: 0;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }

        .totals {
            float: right;
            width: 300px;
            margin-top: 20px;
        }

        .totals table {
            width: 100%;
        }

        .totals td {
            border: none;
            padding: 5px;
        }

        .totals .total-row {
            font-weight: bold;
            font-size: 14px;
            border-top: 2px solid #333;
            padding-top: 10px;
        }

        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
    </style>
</head>

<body>
    <div class="header">
        @php
        $logo = \App\Models\Setting::where('key', 'company_logo')->value('value');
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        @endphp
        @if($logo && file_exists(storage_path('app/public/' . $logo)))
        <img src="{{ storage_path('app/public/' . $logo) }}" style="max-height:70px; margin-bottom: 10px;">
        @endif
        <h1>PURCHASE INVOICE</h1>
        <p>Invoice No: {{ $purchase->invoice_no }}</p>
        <p>Date: {{ $purchase->purchase_date->format('F d, Y') }}</p>
    </div>

    <div class="info-section">
        <div class="info-box">
            <h3>Vendor Information</h3>
            <p><strong>{{ $purchase->vendor->name }}</strong></p>
            @if ($purchase->vendor->company_name)
            <p>{{ $purchase->vendor->company_name }}</p>
            @endif
            @if ($purchase->vendor->address)
            <p>{{ $purchase->vendor->address }}</p>
            @endif
            @if ($purchase->vendor->city || $purchase->vendor->state || $purchase->vendor->zip_code)
            <p>
                {{ $purchase->vendor->city }}{{ $purchase->vendor->city && $purchase->vendor->state ? ', ' : '' }}
                {{ $purchase->vendor->state }} {{ $purchase->vendor->zip_code }}
            </p>
            @endif
            @if ($purchase->vendor->phone)
            <p>Phone: {{ $purchase->vendor->phone }}</p>
            @endif
            @if ($purchase->vendor->email)
            <p>Email: {{ $purchase->vendor->email }}</p>
            @endif
        </div>

        <div class="info-box">
            <h3>Purchase Details</h3>
            <p><strong>Invoice No:</strong> {{ $purchase->invoice_no }}</p>
            <p><strong>Purchase Date:</strong> {{ $purchase->purchase_date->format('F d, Y') }}</p>
            @if ($purchase->due_date)
            <p><strong>Due Date:</strong> {{ $purchase->due_date->format('F d, Y') }}</p>
            @endif
            <p><strong>Payment Status:</strong> {{ ucfirst($purchase->payment_status) }}</p>
            @if ($purchase->payment_method)
            <p><strong>Payment Method:</strong> {{ ucfirst(str_replace('_', ' ', $purchase->payment_method)) }}</p>
            @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Batch No</th>
                <th>Expiry Date</th>
                <th>Qty</th>
                <th>Purchase Price</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($purchase->items as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>
                    {{ $item->product->name }}
                    @if ($item->product->strength)
                    ({{ $item->product->strength }})
                    @endif
                </td>
                <td>{{ $item->batch_no }}</td>
                <td>{{ $item->expiry_date->format('M d, Y') }}</td>
                <td>{{ $item->quantity }}</td>
                <td>{{ $currencySymbol }}{{ number_format($item->purchase_price, 2) }}</td>
                <td>{{ $currencySymbol }}{{ number_format($item->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <table>
            <tr>
                <td>Subtotal:</td>
                <td style="text-align: right;">{{ $currencySymbol }}{{ number_format($purchase->subtotal, 2) }}</td>
            </tr>
            @if ($purchase->tax_amount > 0)
            <tr>
                <td>Tax ({{ $purchase->tax_percent }}%):</td>
                <td style="text-align: right;">{{ $currencySymbol }}{{ number_format($purchase->tax_amount, 2) }}</td>
            </tr>
            @endif
            @if ($purchase->discount_amount > 0)
            <tr>
                <td>Discount:</td>
                <td style="text-align: right;">-{{ $currencySymbol }}{{ number_format($purchase->discount_amount, 2) }}</td>
            </tr>
            @endif
            <tr class="total-row">
                <td>Grand Total:</td>
                <td style="text-align: right;">{{ $currencySymbol }}{{ number_format($purchase->grand_total, 2) }}</td>
            </tr>
        </table>
    </div>

    @if ($purchase->notes)
    <div style="margin-top: 30px; clear: both;">
        <h4>Notes:</h4>
        <p>{{ $purchase->notes }}</p>
    </div>
    @endif

    <div class="footer">
        <p>Generated on {{ now()->format('F d, Y h:i A') }}</p>
        <p>Pharmacy Management System</p>
    </div>
</body>

</html>












