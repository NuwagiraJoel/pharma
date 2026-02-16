<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $product->name }} - {{ \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care') }}</title>
    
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
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
            <!-- Product Image -->
            <div class="bg-white rounded-lg shadow-md p-6">
                @if($product->ecommerceProduct && $product->ecommerceProduct->image)
                <img src="{{ \App\Helpers\AssetHelper::safeImage($product->ecommerceProduct->image) }}" alt="{{ $product->name }}" 
                    class="w-full rounded-lg">
                @else
                <div class="w-full h-96 bg-gradient-to-br from-gray-100 to-gray-200 rounded-lg flex items-center justify-center">
                    <i class="fas fa-pills text-9xl text-gray-400"></i>
                </div>
                @endif
            </div>

            <!-- Product Details -->
            <div class="bg-white rounded-lg shadow-md p-8">
                <div class="mb-4">
                    <span class="text-sm text-gray-500">{{ $product->category->name ?? 'Uncategorized' }}</span>
                </div>
                <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ $product->name }}</h1>
                
                <div class="flex items-center mb-6">
                    <div class="flex text-yellow-400 mr-2">
                        @for($i = 0; $i < 5; $i++)
                        <i class="fas fa-star"></i>
                        @endfor
                    </div>
                    <span class="text-gray-600">({{ rand(20, 100) }} reviews)</span>
                </div>

                <div class="mb-6">
                    <span class="text-4xl font-bold text-pharmacy-yellow">{{ $currencySymbol }}{{ number_format($product->price, 2) }}</span>
                </div>

                @if($product->ecommerceProduct && $product->ecommerceProduct->description)
                <div class="mb-6 prose max-w-none">
                    {!! $product->ecommerceProduct->description !!}
                </div>
                @endif

                <div class="mb-6 space-y-2">
                    <div class="flex items-center">
                        <span class="text-gray-600 w-32">SKU:</span>
                        <span class="font-semibold">{{ $product->sku }}</span>
                    </div>
                    <div class="flex items-center">
                        <span class="text-gray-600 w-32">Availability:</span>
                        <span class="font-semibold {{ $product->stock > 0 ? 'text-green-600' : 'text-red-600' }}">
                            {{ $product->stock > 0 ? $product->stock . ' In Stock' : 'Out of Stock' }}
                        </span>
                    </div>
                </div>

                @if($product->stock > 0)
                <form method="POST" action="{{ route('cart.add') }}" class="flex gap-4 mb-6">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <div class="flex items-center border rounded-lg">
                        <button type="button" onclick="decreaseQty()" class="px-4 py-2 text-gray-600 hover:bg-gray-100">-</button>
                        <input type="number" name="quantity" id="quantity" value="1" min="1" max="{{ $product->stock }}" 
                            class="w-20 px-2 py-2 text-center border-0 focus:outline-none">
                        <button type="button" onclick="increaseQty()" class="px-4 py-2 text-gray-600 hover:bg-gray-100">+</button>
                    </div>
                    <button type="submit" class="flex-1 bg-pharmacy-yellow text-gray-900 py-3 px-8 rounded-lg hover:bg-pharmacy-yellow-dark transition-colors font-semibold flex items-center justify-center gap-2">
                        <i class="fas fa-shopping-cart"></i>
                        Add to Cart
                    </button>
                </form>
                @else
                <button disabled class="w-full bg-gray-400 text-white py-3 px-8 rounded-lg cursor-not-allowed font-semibold">
                    Out of Stock
                </button>
                @endif

                <div class="border-t pt-6">
                    <h3 class="font-semibold mb-4">Product Features</h3>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Certified your trusted medicine destination</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Health essentials made easy trusted pharmacy</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Your prescription to better living friendly</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        @if($relatedProducts->count() > 0)
        <div class="mt-16">
            <h2 class="text-3xl font-bold mb-8">Related Products</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($relatedProducts as $related)
                <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition">
                    <a href="{{ route('product.show', $related) }}">
                        @if($related->ecommerceProduct && $related->ecommerceProduct->image)
                        <img src="{{ \App\Helpers\AssetHelper::safeImage($related->ecommerceProduct->image) }}" alt="{{ $related->name }}" 
                            class="w-full h-48 object-cover">
                        @else
                        <div class="w-full h-48 bg-gray-200 flex items-center justify-center">
                            <i class="fas fa-pills text-6xl text-gray-400"></i>
                        </div>
                        @endif
                        <div class="p-4">
                            <h3 class="font-semibold mb-2">{{ $related->name }}</h3>
                            <p class="text-xl font-bold text-pharmacy-yellow">{{ $currencySymbol }}{{ number_format($related->price, 2) }}</p>
                        </div>
                    </a>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    <script>
        function increaseQty() {
            const qty = document.getElementById('quantity');
            const max = parseInt(qty.getAttribute('max'));
            if (parseInt(qty.value) < max) {
                qty.value = parseInt(qty.value) + 1;
            }
        }
        function decreaseQty() {
            const qty = document.getElementById('quantity');
            if (parseInt(qty.value) > 1) {
                qty.value = parseInt(qty.value) - 1;
            }
        }
    </script>

    <!-- Footer -->
    @include('ecommerce::storefront.partials.footer')
    
    {{-- WhatsApp Floating Button --}}
    @include('ecommerce::storefront.partials.whatsapp-button')
</body>
</html>

