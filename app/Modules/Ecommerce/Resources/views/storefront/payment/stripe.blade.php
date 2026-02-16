<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Complete Payment - Stripe</title>
    @php
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    @endphp
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/vendor/fontawesome.css'])
    <script src="https://js.stripe.com/v3/"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center py-12 px-4">
        <div class="max-w-md w-full">
            <div class="bg-white rounded-lg shadow-xl p-8">
                <div class="mb-6 text-center">
                    <i class="fas fa-credit-card text-6xl text-primary-brand mb-4"></i>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Complete Your Payment</h2>
                    <p class="text-gray-600">Order #{{ $order->order_number }}</p>
                    <p class="text-3xl font-bold text-primary-brand mt-4">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</p>
                </div>
                
                <form id="payment-form">
                    <div id="card-element" class="mb-4 p-4 border border-gray-300 rounded-lg">
                        <!-- Stripe Elements will create form elements here -->
                    </div>
                    
                    <div id="card-errors" role="alert" class="text-red-600 text-sm mb-4"></div>
                    
                    <button id="submit-button" class="w-full bg-primary-brand text-white py-3 rounded-lg hover:bg-primary-brand/90 font-semibold">
                        Pay {{ $currencySymbol }}{{ number_format($order->total, 2) }}
                    </button>
                </form>
                
                <p class="text-sm text-gray-500 mt-4 text-center">Secure payment powered by Stripe</p>
            </div>
        </div>
    </div>

    <script>
        @if(empty($publicKey))
        // Show error if API key is missing
        document.addEventListener('DOMContentLoaded', function() {
            alert('Stripe API Key is not configured. Please contact the administrator.');
            window.location.href = '{{ route("checkout.index") }}';
        });
        @else
        var stripe = Stripe('{{ $publicKey }}');
        var elements = stripe.elements();
        
        var style = {
            base: {
                color: '#32325d',
                fontFamily: 'Arial, sans-serif',
                fontSize: '16px',
            }
        };
        
        var card = elements.create('card', { style: style });
        card.mount('#card-element');
        
        card.on('change', function(event) {
            var displayError = document.getElementById('card-errors');
            if (event.error) {
                displayError.textContent = event.error.message;
            } else {
                displayError.textContent = '';
            }
        });
        
        var form = document.getElementById('payment-form');
        form.addEventListener('submit', function(event) {
            event.preventDefault();
            
            var submitButton = document.getElementById('submit-button');
            submitButton.disabled = true;
            submitButton.textContent = 'Processing...';
            
            stripe.createPaymentMethod({
                type: 'card',
                card: card,
                billing_details: {
                    name: '{{ $order->customer_name }}',
                    email: '{{ $order->customer_email }}',
                    phone: '{{ $order->customer_phone }}',
                }
            }).then(function(result) {
                if (result.error) {
                    var errorElement = document.getElementById('card-errors');
                    errorElement.textContent = result.error.message;
                    submitButton.disabled = false;
                    submitButton.textContent = 'Pay {{ $currencySymbol }}{{ number_format($order->total, 2) }}';
                } else {
                    // For full implementation, create PaymentIntent on server and confirm here
                    // For now, redirect to success (simplified)
                    window.location.href = '{{ route("checkout.success", $order) }}';
                }
            });
        });
        @endif
    </script>
</body>
</html>

