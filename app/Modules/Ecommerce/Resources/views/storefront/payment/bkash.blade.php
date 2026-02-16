<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Complete Payment - bKash</title>
    @php
        $currency = \App\Models\Setting::get('currency', 'BDT');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    @endphp
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://scripts.sandbox.bka.sh/versions/1.2.0-beta/checkout/bKash-checkout.js"></script>
    @vite(['resources/css/vendor/fontawesome.css'])
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center py-12 px-4">
        <div class="max-w-md w-full">
            <div class="bg-white rounded-lg shadow-xl p-8 text-center">
                <div class="mb-6">
                    <i class="fas fa-mobile-alt text-6xl text-primary-brand mb-4"></i>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Complete Your Payment</h2>
                    <p class="text-gray-600">Order #{{ $order->order_number }}</p>
                    <p class="text-3xl font-bold text-primary-brand mt-4">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</p>
                </div>
                
                <button id="bKash-button" class="w-full bg-primary-brand text-white py-3 rounded-lg hover:bg-primary-brand/90 font-semibold mb-4">
                    Pay with bKash
                </button>
                
                <p class="text-sm text-gray-500">You will be redirected to bKash secure payment page</p>
            </div>
        </div>
    </div>

    <script>
        // bKash payment integration
        // Note: This is a simplified implementation
        // Full implementation requires server-side token generation and payment creation
        
        document.getElementById('bKash-button').onclick = function() {
            // For production, you would:
            // 1. Get grant token from server
            // 2. Create payment with bKash API
            // 3. Execute payment
            
            // Simplified flow - redirect to callback
            // In production, implement full bKash checkout flow
            alert('bKash payment integration requires server-side token management. Please implement according to bKash API documentation.');
            
            // For now, redirect to success (this should be replaced with actual bKash flow)
            window.location.href = '{{ route("payment.bkash.callback") }}?paymentID=TEST&status=success&orderID={{ $order->order_number }}';
        };
    </script>
</body>
</html>

