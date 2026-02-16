<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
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
            color: #333;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .info-section {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        .info-left, .info-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .info-right {
            text-align: right;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #f4f4f4;
            font-weight: bold;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .total-section {
            margin-top: 20px;
            float: right;
            width: 300px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px solid #eee;
        }
        .total-row.final {
            font-weight: bold;
            font-size: 16px;
            border-top: 2px solid #333;
            border-bottom: 2px solid #333;
            padding: 10px 0;
            margin-top: 10px;
        }
        .footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-processing { background: #dbeafe; color: #1e40af; }
        .status-shipped { background: #e9d5ff; color: #6b21a8; }
        .status-delivered { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $companyName }}</h1>
        @if($companyAddress)
        <p>{{ $companyAddress }}</p>
        @endif
        @if($companyPhone)
        <p>Phone: {{ $companyPhone }}</p>
        @endif
        @if($companyEmail)
        <p>Email: {{ $companyEmail }}</p>
        @endif
    </div>

    <div class="info-section">
        <div class="info-left">
            <h3 style="margin-top: 0;">Bill To:</h3>
            <p><strong>{{ $order->customer_name }}</strong></p>
            <p>{{ $order->shipping_address }}</p>
            <p>{{ $order->shipping_city }}, {{ $order->shipping_state }} {{ $order->shipping_postal_code }}</p>
            <p>{{ $order->shipping_country }}</p>
            <p>Phone: {{ $order->customer_phone }}</p>
            <p>Email: {{ $order->customer_email }}</p>
        </div>
        <div class="info-right">
            <h3 style="margin-top: 0;">Invoice Details:</h3>
            <p><strong>Order Number:</strong> {{ $order->order_number }}</p>
            <p><strong>Order Date:</strong> {{ $order->created_at->format('F d, Y') }}</p>
            <p><strong>Order Status:</strong> 
                <span class="status-badge status-{{ $order->order_status }}">
                    {{ ucfirst($order->order_status) }}
                </span>
            </p>
            <p><strong>Payment Status:</strong> {{ ucfirst($order->payment_status) }}</p>
            <p><strong>Payment Method:</strong> {{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>SKU</th>
                <th class="text-center">Quantity</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $item->product_name }}</td>
                <td>{{ $item->product_sku }}</td>
                <td class="text-center">{{ $item->quantity }}</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($item->price, 2) }}</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($item->subtotal, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="total-section">
        <div class="total-row">
            <span>Subtotal:</span>
            <span>{{ $currencySymbol }}{{ number_format($order->subtotal, 2) }}</span>
        </div>
        @if($order->shipping_cost > 0)
        <div class="total-row">
            <span>Shipping:</span>
            <span>{{ $currencySymbol }}{{ number_format($order->shipping_cost, 2) }}</span>
        </div>
        @endif
        @if($order->vat_amount > 0)
        <div class="total-row">
            <span>VAT:</span>
            <span>{{ $currencySymbol }}{{ number_format($order->vat_amount, 2) }}</span>
        </div>
        @endif
        @if($order->tax_amount > 0)
        <div class="total-row">
            <span>TAX/GST:</span>
            <span>{{ $currencySymbol }}{{ number_format($order->tax_amount, 2) }}</span>
        </div>
        @endif
        @if($order->discount_amount > 0)
        <div class="total-row">
            <span>Discount:</span>
            <span>-{{ $currencySymbol }}{{ number_format($order->discount_amount, 2) }}</span>
        </div>
        @endif
        <div class="total-row final">
            <span>Total:</span>
            <span>{{ $currencySymbol }}{{ number_format($order->total, 2) }}</span>
        </div>
    </div>

    @if($order->notes)
    <div style="margin-top: 30px; padding: 15px; background: #f9fafb; border-left: 4px solid #3b82f6;">
        <strong>Notes:</strong>
        <p style="margin: 5px 0 0 0;">{{ $order->notes }}</p>
    </div>
    @endif

    <div class="footer">
        <p>Thank you for your business!</p>
        <p>This is a computer-generated invoice. No signature required.</p>
    </div>
</body>
</html>

