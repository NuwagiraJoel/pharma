<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Complete Payment - Paytm</title>
    @php
        $currency = \App\Models\Setting::get('currency', 'INR');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    @endphp
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @vite(['resources/css/vendor/fontawesome.css'])
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center py-12 px-4">
        <div class="max-w-md w-full">
            <div class="bg-white rounded-lg shadow-xl p-8 text-center">
                <div class="mb-6">
                    <i class="fas fa-wallet text-6xl text-primary-brand mb-4"></i>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Complete Your Payment</h2>
                    <p class="text-gray-600">Order #{{ $order->order_number }}</p>
                    <p class="text-3xl font-bold text-primary-brand mt-4">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</p>
                </div>
                
                <p class="text-sm text-gray-500 mb-4">Redirecting to Paytm secure payment page...</p>
                
                <form method="POST" action="{{ $baseUrl }}/theia/processTransaction" name="paytmForm" id="paytmForm">
                    @foreach($params as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <input type="hidden" name="CHECKSUMHASH" value="{{ $checksum }}">
                    
                    <button type="submit" class="w-full bg-primary-brand text-white py-3 rounded-lg hover:bg-primary-brand/90 font-semibold">
                        <i class="fas fa-spinner fa-spin mr-2" id="loading-spinner"></i>
                        Redirecting to Paytm...
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Auto-submit form to redirect to Paytm
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('paytmForm').submit();
        });
    </script>
</body>
</html>

