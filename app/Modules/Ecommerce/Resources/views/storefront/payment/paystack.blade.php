<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Complete Payment - Paystack</title>
    @php
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    @endphp
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/vendor/fontawesome.css'])
    <script src="https://js.paystack.co/v1/inline.js"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center py-12 px-4">
        <div class="max-w-md w-full">
            <div class="bg-white rounded-lg shadow-xl p-8 text-center">
                <div class="mb-6">
                    <i class="fas fa-credit-card text-6xl text-primary-brand mb-4"></i>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Complete Your Payment</h2>
                    <p class="text-gray-600">Order #{{ $order->order_number }}</p>
                    <p class="text-3xl font-bold text-primary-brand mt-4">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</p>
                </div>
                
                <button id="paystack-button" class="w-full bg-primary-brand text-white py-3 rounded-lg hover:bg-primary-brand/90 font-semibold">
                    Pay Now
                </button>
                
                <p class="text-sm text-gray-500 mt-4">You will be redirected to Paystack secure payment page</p>
            </div>
        </div>
    </div>

    <script>
        @if(empty($publicKey))
        // Show error if API key is missing
        document.addEventListener('DOMContentLoaded', function() {
            alert('Paystack API Key is not configured. Please contact the administrator.');
            window.location.href = '{{ route("checkout.index") }}';
        });
        @else
        // Validate API key format on client side
        var publicKey = '{{ $publicKey }}';
        if (!publicKey.match(/^pk_(test|live)_[a-zA-Z0-9]+$/)) {
            document.addEventListener('DOMContentLoaded', function() {
                alert('Invalid Paystack API Key format. Please check your Payment Settings. The key should start with "pk_test_" or "pk_live_".');
                window.location.href = '{{ route("checkout.index") }}';
            });
        } else {
            document.getElementById('paystack-button').onclick = function() {
                try {
                    var handler = PaystackPop.setup({
                        key: publicKey,
                        email: '{{ $order->customer_email }}',
                        amount: {{ $amount }},
                        currency: '{{ $currency }}',
                        ref: '{{ $order->order_number }}-' + Math.floor((Math.random() * 1000000000) + 1),
                        metadata: {
                            custom_fields: [{
                                display_name: "Order Number",
                                variable_name: "order_number",
                                value: "{{ $order->order_number }}"
                            }]
                        },
                        callback: function(response) {
                            window.location.href = '{{ route("payment.paystack.callback") }}?reference=' + response.reference;
                        },
                        onClose: function() {
                            window.location.href = '{{ route("payment.cancel", "paystack") }}';
                        }
                    });
                    handler.openIframe();
                } catch (error) {
                    console.error('Paystack Error:', error);
                    alert('Error initializing Paystack payment: ' + error.message);
                }
            };
            
            // Auto-open payment dialog
            document.getElementById('paystack-button').click();
        }
        @endif
    </script>
</body>
</html>

