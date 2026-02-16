<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Shopping Cart - {{ \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care') }}</title>
    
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
    
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/vendor/fontawesome.css'])
    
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

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <h1 class="text-3xl font-bold mb-8">Shopping Cart</h1>

        @if(count($cartItems) > 0)
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 space-y-4">
                @foreach($cartItems as $item)
                <div class="bg-white rounded-lg shadow-md p-6 flex gap-4">
                    @if($item['product']->ecommerceProduct && $item['product']->ecommerceProduct->image)
                    <img src="{{ \App\Helpers\AssetHelper::safeImage($item['product']->ecommerceProduct->image) }}" 
                        alt="{{ $item['product']->name }}" class="w-24 h-24 object-cover rounded">
                    @else
                    <div class="w-24 h-24 bg-gray-200 rounded flex items-center justify-center">
                        <i class="fas fa-pills text-4xl text-gray-400"></i>
                    </div>
                    @endif
                    <div class="flex-1">
                        <h3 class="font-semibold text-lg mb-1">{{ $item['product']->name }}</h3>
                        <p class="text-gray-600 text-sm mb-2">SKU: {{ $item['product']->sku }}</p>
                        <div class="flex items-center gap-4">
                            <form method="POST" action="{{ route('cart.update') }}" class="flex items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="product_id" value="{{ $item['product']->id }}">
                                <div class="flex items-center border rounded">
                                    <button type="button" onclick="this.parentElement.querySelector('input').stepDown()" 
                                        class="px-3 py-1 text-gray-600 hover:bg-gray-100">-</button>
                                    <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="{{ $item['product']->stock }}" 
                                        class="w-16 px-2 py-1 text-center border-0 focus:outline-none" onchange="this.form.submit()">
                                    <button type="button" onclick="this.parentElement.querySelector('input').stepUp()" 
                                        class="px-3 py-1 text-gray-600 hover:bg-gray-100">+</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('cart.remove', $item['product']->id) }}" class="inline">
                                @csrf
                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                                    <i class="fas fa-trash mr-1"></i>Remove
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-xl font-bold text-pharmacy-yellow">{{ $currencySymbol }}{{ number_format($item['subtotal'], 2) }}</p>
                        <p class="text-sm text-gray-600">{{ $currencySymbol }}{{ number_format($item['product']->price, 2) }} each</p>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-md p-6 sticky top-4">
                    <h2 class="text-xl font-bold mb-4">Order Summary</h2>
                    <div class="space-y-3 mb-4 pb-4 border-b">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Subtotal:</span>
                            <span class="font-semibold">{{ $currencySymbol }}{{ number_format($total, 2) }}</span>
                        </div>
                        @if($vatAmount > 0)
                        <div class="flex justify-between">
                            <span class="text-gray-600">VAT ({{ number_format($vatPercent, 2) }}%):</span>
                            <span>{{ $currencySymbol }}{{ number_format($vatAmount, 2) }}</span>
                        </div>
                        @endif
                        @if($taxAmount > 0)
                        <div class="flex justify-between">
                            <span class="text-gray-600">TAX/GST ({{ number_format($taxPercent, 2) }}%):</span>
                            <span>{{ $currencySymbol }}{{ number_format($taxAmount, 2) }}</span>
                        </div>
                        @endif
                        <div class="flex justify-between">
                            <span class="text-gray-600">Shipping:</span>
                            <span class="text-gray-600">Calculated at checkout</span>
                        </div>
                    </div>
                    <div class="flex justify-between font-bold text-xl mb-6">
                        <span>Total:</span>
                        <span class="text-pharmacy-yellow">{{ $currencySymbol }}{{ number_format($total + $vatAmount + $taxAmount, 2) }}</span>
                    </div>
                    <a href="{{ route('checkout.index') }}" 
                        class="block w-full bg-pharmacy-yellow text-gray-900 text-center py-3 rounded-lg hover:bg-pharmacy-yellow-dark transition-colors font-semibold">
                        <i class="fas fa-lock mr-2"></i>Proceed to Checkout
                    </a>
                    <a href="{{ route('home') }}" 
                        class="block w-full text-center py-3 mt-3 text-primary-brand hover:underline">
                        Continue Shopping
                    </a>
                </div>
            </div>
        </div>
        @else
        <div class="bg-white rounded-lg shadow-md p-12 text-center">
            <i class="fas fa-shopping-cart text-6xl text-gray-300 mb-4"></i>
            <p class="text-xl text-gray-600 mb-4">Your cart is empty</p>
            <a href="{{ route('home') }}" 
                class="inline-block bg-pharmacy-yellow text-gray-900 px-8 py-3 rounded-lg hover:bg-pharmacy-yellow-dark font-semibold">
                Start Shopping
            </a>
        </div>
        @endif
    </div>

    <!-- Footer -->
    @include('ecommerce::storefront.partials.footer')
    
    {{-- WhatsApp Floating Button --}}
    @include('ecommerce::storefront.partials.whatsapp-button')
</body>
</html>

