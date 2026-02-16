<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Complete Payment - Razorpay</title>
    @php
        $currency = \App\Models\Setting::get('currency', 'INR');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    @endphp
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    @vite(['resources/css/vendor/fontawesome.css'])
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
                
                <button id="rzp-button" class="w-full bg-primary-brand text-white py-3 rounded-lg hover:bg-primary-brand/90 font-semibold">
                    Pay Now
                </button>
                
                <p class="text-sm text-gray-500 mt-4">You will be redirected to Razorpay secure payment page</p>
            </div>
        </div>
    </div>

    <script>
        @if(empty($key))
        // Show error if API key is missing
        document.addEventListener('DOMContentLoaded', function() {
            alert('Razorpay API Key is not configured. Please contact the administrator.');
            window.location.href = '{{ route("checkout.index") }}';
        });
        @else
        var options = {
            "key": "{{ $key }}",
            "amount": {{ $amount }},
            "currency": "{{ $currency }}",
            "name": "{{ \App\Models\Setting::get('company_name', 'Pharmacy Care') }}",
            "description": "Order #{{ $order->order_number }}",
            "order_id": "{{ $order->order_number }}",
            "handler": function (response) {
                // Submit payment details to callback
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route("payment.razorpay.callback") }}';
                
                var csrfToken = document.querySelector('meta[name="csrf-token"]');
                if (csrfToken) {
                    var csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_token';
                    csrfInput.value = csrfToken.getAttribute('content');
                    form.appendChild(csrfInput);
                }
                
                var paymentId = document.createElement('input');
                paymentId.type = 'hidden';
                paymentId.name = 'razorpay_payment_id';
                paymentId.value = response.razorpay_payment_id;
                form.appendChild(paymentId);
                
                var orderId = document.createElement('input');
                orderId.type = 'hidden';
                orderId.name = 'razorpay_order_id';
                orderId.value = response.razorpay_order_id;
                form.appendChild(orderId);
                
                var signature = document.createElement('input');
                signature.type = 'hidden';
                signature.name = 'razorpay_signature';
                signature.value = response.razorpay_signature;
                form.appendChild(signature);
                
                document.body.appendChild(form);
                form.submit();
            },
            "prefill": {
                "name": "{{ $order->customer_name }}",
                "email": "{{ $order->customer_email }}",
                "contact": "{{ $order->customer_phone }}"
            },
            "theme": {
                "color": "#667eea"
            }
        };
        
        var rzp = new Razorpay(options);
        
        document.getElementById('rzp-button').onclick = function(e) {
            rzp.open();
            e.preventDefault();
        };
        
        // Auto-open payment dialog
        rzp.open();
        @endif
    </script>
</body>
</html>

