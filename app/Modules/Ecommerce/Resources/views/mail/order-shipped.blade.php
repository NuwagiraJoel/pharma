<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Shipped</title>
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
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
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
        .shipping-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #10b981;
        }
        .button {
            display: inline-block;
            padding: 12px 30px;
            background: #10b981;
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
        <h1>🚚 Your Order Has Shipped!</h1>
    </div>

    <div class="content">
        <p>Dear {{ $order->customer_name }},</p>
        
        <p>Great news! Your order has been shipped and is on its way to you.</p>

        <div class="shipping-box">
            <h2>Order #{{ $order->order_number }}</h2>
            <p><strong>Shipping Address:</strong></p>
            <p>{{ $order->shipping_address }}</p>
            <p>{{ $order->shipping_city }}, {{ $order->shipping_state }} {{ $order->shipping_postal_code }}</p>
            <p>{{ $order->shipping_country }}</p>
            
            @if($trackingNumber)
            <p style="margin-top: 15px;"><strong>Tracking Number:</strong> <span style="color: #10b981; font-weight: bold;">{{ $trackingNumber }}</span></p>
            @endif
        </div>

        <p>You should receive your order within the estimated delivery time. We'll notify you once it's delivered.</p>

        @if(auth()->check())
        <p style="text-align: center;">
            <a href="{{ route('customer.orders.show', $order) }}" class="button">Track Your Order</a>
        </p>
        @endif

        <p>If you have any questions about your shipment, please don't hesitate to contact us.</p>

        <p>Thank you for choosing {{ $companyName }}!</p>
    </div>

    <div class="footer">
        <p>{{ $companyName }}</p>
        <p>This is an automated email. Please do not reply to this message.</p>
    </div>
</body>
</html>

