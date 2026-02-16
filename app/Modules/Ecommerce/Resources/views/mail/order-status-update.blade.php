<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Status Update</title>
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
        .status-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #667eea;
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
        <h1>Order Status Updated</h1>
    </div>

    <div class="content">
        <p>Dear {{ $order->customer_name }},</p>
        
        <p>We wanted to let you know that your order status has been updated.</p>

        <div class="status-box">
            <h2>Order #{{ $order->order_number }}</h2>
            @if($oldStatus)
            <p><strong>Previous Status:</strong> {{ ucfirst($oldStatus) }}</p>
            @endif
            <p><strong>Current Status:</strong> <span style="color: #667eea; font-weight: bold;">{{ ucfirst($newStatus) }}</span></p>
        </div>

        @if($newStatus === 'processing')
        <p>Your order is now being processed. We'll prepare your items and get them ready for shipment.</p>
        @elseif($newStatus === 'shipped')
        <p>Great news! Your order has been shipped. You should receive it soon.</p>
        @elseif($newStatus === 'delivered')
        <p>Your order has been delivered! We hope you're satisfied with your purchase.</p>
        @elseif($newStatus === 'cancelled')
        <p>We're sorry to inform you that your order has been cancelled. If you have any questions, please contact us.</p>
        @endif

        @if(auth()->check())
        <p style="text-align: center;">
            <a href="{{ route('customer.orders.show', $order) }}" class="button">View Order Details</a>
        </p>
        @endif

        <p>If you have any questions about your order, please don't hesitate to contact us.</p>

        <p>Thank you for choosing {{ $companyName }}!</p>
    </div>

    <div class="footer">
        <p>{{ $companyName }}</p>
        <p>This is an automated email. Please do not reply to this message.</p>
    </div>
</body>
</html>

