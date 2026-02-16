<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Order Confirmed - {{ \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care') }}</title>
    
    @php
        $storeName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care');
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        // Get Main PMS logo and favicon
        $companyLogo = \App\Models\Setting::get('company_logo');
        $favicon = \App\Models\Setting::get('favicon');
        $companyName = \App\Models\Setting::get('company_name', 'Pharmacy Care');
        $pwaThemeColor = \App\Models\Setting::get('pwa_theme_color', '#FCD34D');
    @endphp
    
    {{-- Favicon --}}
    @php
        $faviconUrl = \App\Helpers\AssetHelper::publicStorageUrl($favicon);
    @endphp
    @if($faviconUrl)
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
    @else
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>💊</text></svg>">
    @endif
    
    {{-- PWA Manifest --}}
    <link rel="manifest" href="{{ route('manifest.json') }}">
    <meta name="theme-color" content="{{ $pwaThemeColor }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $companyName }}">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @vite(['resources/css/vendor/fontawesome.css'])
    
    {{-- Register Service Worker for PWA --}}
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/service-worker.js')
                    .then((registration) => {
                    })
                    .catch((registrationError) => {
                    });
            });
        }
    </script>
</head>
<body class="bg-gray-50">
    @include('ecommerce::storefront.partials.header')
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="bg-white rounded-lg shadow-lg p-8 text-center">
            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-check text-4xl text-green-600"></i>
            </div>
            <h1 class="text-3xl font-bold mb-4">Order Confirmed!</h1>
            <p class="text-gray-600 mb-6">Thank you for your order. Your order number is:</p>
            <p class="text-2xl font-bold text-pharmacy-yellow mb-8">{{ $order->order_number }}</p>
            
            <div class="text-left bg-gray-50 rounded-lg p-6 mb-6">
                <h2 class="font-semibold mb-4">Order Summary</h2>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span>Subtotal:</span>
                        <span>{{ $currencySymbol }}{{ number_format($order->subtotal, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Shipping:</span>
                        <span>{{ $currencySymbol }}{{ number_format($order->shipping_cost, 2) }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-lg border-t pt-2">
                        <span>Total:</span>
                        <span class="text-pharmacy-yellow">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</span>
                    </div>
                </div>
            </div>

            <p class="text-gray-600 mb-6">We'll send you an email confirmation shortly.</p>
            <a href="{{ route('home') }}" class="inline-block bg-pharmacy-yellow text-gray-900 px-6 py-3 rounded-lg hover:bg-pharmacy-yellow-dark font-semibold">
                Continue Shopping
            </a>
        </div>
    </div>
    {{-- WhatsApp Floating Button --}}
    @include('ecommerce::storefront.partials.whatsapp-button')
</body>
</html>

