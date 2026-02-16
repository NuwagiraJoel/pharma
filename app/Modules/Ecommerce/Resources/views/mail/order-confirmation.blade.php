<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px 10px 0 0;
        }
        .content {
            background: #f9fafb;
            padding: 30px;
            border-radius: 0 0 10px 10px;
        }
        .order-info {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .order-items {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #f4f4f4;
            font-weight: bold;
        }
        .total {
            text-align: right;
            font-size: 18px;
            font-weight: bold;
            color: #667eea;
            margin-top: 15px;
        }
        .button {
            display: inline-block;
            padding: 12px 30px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 20px 0;
        }
        .footer {
            text-align: center;
            color: #666;
            font-size: 12px;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Order Confirmed!</h1>
        <p>Thank you for your purchase</p>
    </div>

    <div class="content">
        <p>Dear {{ $order->customer_name }},</p>
        
        <p>We're excited to confirm that your order has been received and is being processed!</p>

        <div class="order-info">
            <h2>Order Details</h2>
            <p><strong>Order Number:</strong> {{ $order->order_number }}</p>
            <p><strong>Order Date:</strong> {{ $order->created_at->format('F d, Y h:i A') }}</p>
            <p><strong>Payment Method:</strong> {{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}</p>
            <p><strong>Status:</strong> {{ ucfirst($order->order_status) }}</p>
        </div>

        <div class="order-items">
            <h2>Order Items</h2>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                    <tr>
                        <td>{{ $item->product_name }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $currencySymbol }}{{ number_format($item->price, 2) }}</td>
                        <td>{{ $currencySymbol }}{{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            
            <div class="total">
                <p>Subtotal: {{ $currencySymbol }}{{ number_format($order->subtotal, 2) }}</p>
                @if($order->shipping_cost > 0)
                <p>Shipping: {{ $currencySymbol }}{{ number_format($order->shipping_cost, 2) }}</p>
                @endif
                @if($order->vat_amount > 0)
                <p>VAT: {{ $currencySymbol }}{{ number_format($order->vat_amount, 2) }}</p>
                @endif
                @if($order->tax_amount > 0)
                <p>TAX/GST: {{ $currencySymbol }}{{ number_format($order->tax_amount, 2) }}</p>
                @endif
                @if($order->discount_amount > 0)
                <p>Discount: -{{ $currencySymbol }}{{ number_format($order->discount_amount, 2) }}</p>
                @endif
                <p style="font-size: 20px; margin-top: 10px;">Total: {{ $currencySymbol }}{{ number_format($order->total, 2) }}</p>
            </div>
        </div>

        <div class="order-info">
            <h2>Shipping Address</h2>
            <p>{{ $order->customer_name }}</p>
            <p>{{ $order->shipping_address }}</p>
            <p>{{ $order->shipping_city }}, {{ $order->shipping_state }} {{ $order->shipping_postal_code }}</p>
            <p>{{ $order->shipping_country }}</p>
        </div>

        @if(auth()->check())
        <p style="text-align: center;">
            <a href="{{ route('customer.orders.show', $order) }}" class="button">View Order Details</a>
        </p>
        @endif

        <p>We'll send you another email when your order ships. If you have any questions, please don't hesitate to contact us.</p>

        <p>Thank you for choosing {{ $companyName }}!</p>
    </div>

    <div class="footer">
        <p>{{ $companyName }}</p>
        <p>This is an automated email. Please do not reply to this message.</p>
    </div>
</body>
</html>

