<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $category->name }} - {{ \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care') }}</title>
    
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
        <!-- Breadcrumb -->
        <nav class="mb-6">
            <ol class="flex items-center space-x-2 text-sm text-gray-600">
                <li><a href="{{ route('home') }}" class="hover:text-primary-brand">Home</a></li>
                <li><i class="fas fa-chevron-right text-xs"></i></li>
                <li class="text-gray-900 font-semibold">{{ $category->name }}</li>
            </ol>
        </nav>

        <!-- Category Banner -->
        @if(isset($categoryBanners) && $categoryBanners->count() > 0)
        <div class="mb-8">
            @foreach($categoryBanners as $banner)
            <div class="relative rounded-lg overflow-hidden">
                @if($banner->link_url)
                <a href="{{ $banner->link_url }}" onclick="trackBannerClick({{ $banner->id }})">
                @endif
                    <picture>
                        {{-- Desktop Image (1920px and above) --}}
                        @if($banner->image_path_desktop)
                        <source media="(min-width: 1024px)" srcset="{{ \App\Helpers\AssetHelper::safeImage($banner->image_path_desktop) }}">
                        @endif
                        {{-- Tablet Image (768px to 1023px) --}}
                        @if($banner->image_path_tablet)
                        <source media="(min-width: 768px)" srcset="{{ \App\Helpers\AssetHelper::safeImage($banner->image_path_tablet) }}">
                        @endif
                        {{-- Mobile Image (below 768px) or fallback --}}
                        @if($banner->image_path_mobile)
                        <img src="{{ \App\Helpers\AssetHelper::safeImage($banner->image_path_mobile) }}" 
                            alt="{{ $banner->title }}" 
                            class="w-full h-48 md:h-64 object-cover object-center-left">
                        @elseif($banner->image_path_tablet)
                        <img src="{{ \App\Helpers\AssetHelper::safeImage($banner->image_path_tablet) }}" 
                            alt="{{ $banner->title }}" 
                            class="w-full h-48 md:h-64 object-cover object-center-left">
                        @elseif($banner->image_path_desktop)
                        <img src="{{ \App\Helpers\AssetHelper::safeImage($banner->image_path_desktop) }}" 
                            alt="{{ $banner->title }}" 
                            class="w-full h-48 md:h-64 object-cover object-center-left">
                        @elseif($banner->image_path)
                        <img src="{{ \App\Helpers\AssetHelper::safeImage($banner->image_path) }}" 
                            alt="{{ $banner->title }}" 
                            class="w-full h-48 md:h-64 object-cover object-center-left">
                        @endif
                    </picture>
                @if($banner->link_url)
                </a>
                @endif
            </div>
            @endforeach
        </div>
        @endif

        <div class="mb-8 flex items-center space-x-4">
            @if($category->banner_image)
            <div class="w-24 h-24 rounded-xl overflow-hidden">
                <img src="{{ \App\Helpers\AssetHelper::safeImage($category->banner_image) }}" alt="{{ $category->name }}" 
                    class="w-full h-full object-cover">
            </div>
            @elseif($category->image)
            <div class="w-24 h-24 rounded-xl overflow-hidden">
                <img src="{{ \App\Helpers\AssetHelper::safeImage($category->image) }}" alt="{{ $category->name }}" 
                    class="w-full h-full object-cover">
            </div>
            @else
            <div class="w-16 h-16 bg-gradient-to-br from-pharmacy-yellow to-primary-brand rounded-xl flex items-center justify-center">
                <i class="fas {{ $category->icon ?? 'fa-pills' }} text-3xl text-white"></i>
            </div>
            @endif
            <div>
                <h1 class="text-4xl font-bold text-gray-900 mb-2">{{ $category->name }}</h1>
                <p class="text-gray-600">{{ $products->total() }} {{ $products->total() == 1 ? 'product' : 'products' }} found</p>
            </div>
        </div>

        <!-- Filters and Sorting -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8" x-data="{ filtersOpen: false }">
            <form method="GET" action="{{ route('category.show', $category) }}" class="space-y-4">
                <div class="flex flex-wrap items-center gap-4">
                    <!-- Search -->
                    <div class="flex-1 min-w-[200px]">
                        <input type="text" name="search" value="{{ request('search') }}" 
                            placeholder="Search products..." 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-brand focus:border-transparent">
                    </div>

                    <!-- Price Range -->
                    <div class="flex items-center gap-2">
                        <input type="number" name="min_price" value="{{ request('min_price') }}" 
                            placeholder="Min" step="0.01" min="0"
                            class="w-24 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-brand">
                        <span class="text-gray-500">-</span>
                        <input type="number" name="max_price" value="{{ request('max_price') }}" 
                            placeholder="Max" step="0.01" min="0"
                            class="w-24 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-brand">
                    </div>

                    <!-- Stock Status -->
                    <select name="stock_status" 
                        class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-brand">
                        <option value="">All Stock</option>
                        <option value="in_stock" {{ request('stock_status') == 'in_stock' ? 'selected' : '' }}>In Stock</option>
                        <option value="out_of_stock" {{ request('stock_status') == 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
                    </select>

                    <!-- Sort -->
                    <select name="sort" 
                        class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-brand">
                        <option value="name" {{ request('sort') == 'name' ? 'selected' : '' }}>Sort by Name</option>
                        <option value="price_low" {{ request('sort') == 'price_low' ? 'selected' : '' }}>Price: Low to High</option>
                        <option value="price_high" {{ request('sort') == 'price_high' ? 'selected' : '' }}>Price: High to Low</option>
                        <option value="newest" {{ request('sort') == 'newest' ? 'selected' : '' }}>Newest First</option>
                        <option value="stock" {{ request('sort') == 'stock' ? 'selected' : '' }}>Most Stock</option>
                    </select>

                    <!-- Buttons -->
                    <button type="submit" 
                        class="px-6 py-2 bg-primary-brand text-white rounded-lg hover:bg-primary-brand/90 font-semibold">
                        <i class="fas fa-filter mr-2"></i>Apply Filters
                    </button>
                    <a href="{{ route('category.show', $category) }}" 
                        class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-semibold">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                </div>

                @if($priceRange && ($priceRange->min_price || $priceRange->max_price))
                <div class="text-sm text-gray-600">
                    <i class="fas fa-info-circle mr-2"></i>
                    Price range: {{ $currencySymbol }}{{ number_format($priceRange->min_price ?? 0, 2) }} - {{ $currencySymbol }}{{ number_format($priceRange->max_price ?? 0, 2) }}
                </div>
                @endif
            </form>
        </div>

        @if($products->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($products as $product)
            <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition-all duration-300 group">
                <div class="relative">
                    <a href="{{ route('product.show', $product) }}">
                        @if($product->ecommerceProduct && $product->ecommerceProduct->image)
                        <img src="{{ \App\Helpers\AssetHelper::safeImage($product->ecommerceProduct->image) }}" alt="{{ $product->name }}" 
                            class="w-full h-64 object-cover group-hover:scale-105 transition-transform duration-300">
                        @else
                        <div class="w-full h-64 bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                            <i class="fas fa-pills text-6xl text-gray-400"></i>
                        </div>
                        @endif
                    </a>
                    @if($product->stock > 0)
                    <span class="absolute top-2 left-2 bg-green-500 text-white text-xs px-2 py-1 rounded">In Stock</span>
                    @else
                    <span class="absolute top-2 left-2 bg-red-500 text-white text-xs px-2 py-1 rounded">Out of Stock</span>
                    @endif
                </div>
                <div class="p-4">
                    <p class="text-sm text-gray-500 mb-1">{{ $category->name }}</p>
                    <h3 class="font-semibold text-lg mb-2 line-clamp-2">
                        <a href="{{ route('product.show', $product) }}" class="hover:text-primary-brand">
                            {{ $product->name }}
                        </a>
                    </h3>
                    <div class="flex items-center mb-3">
                        <div class="flex text-yellow-400">
                            @for($i = 0; $i < 5; $i++)
                            <i class="fas fa-star text-xs"></i>
                            @endfor
                        </div>
                        <span class="text-xs text-gray-500 ml-2">({{ rand(10, 50) }})</span>
                    </div>
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-2xl font-bold text-pharmacy-yellow">{{ $currencySymbol }}{{ number_format($product->price, 2) }}</span>
                        <span class="text-xs text-gray-500">Stock: {{ $product->stock }}</span>
                    </div>
                    <form method="POST" action="{{ route('cart.add') }}">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" 
                            class="w-full bg-pharmacy-yellow text-gray-900 py-2 rounded-lg hover:bg-pharmacy-yellow-dark transition-colors font-semibold flex items-center justify-center gap-2"
                            {{ $product->stock <= 0 ? 'disabled' : '' }}>
                            <i class="fas fa-shopping-cart"></i>
                            Add to cart
                        </button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
        <div class="mt-8">
            {{ $products->links() }}
        </div>
        @else
        <div class="bg-white rounded-lg shadow-md p-12 text-center">
            <i class="fas fa-box-open text-6xl text-gray-300 mb-4"></i>
            <p class="text-xl text-gray-600 mb-4">No products found in this category</p>
            <a href="{{ route('home') }}" 
                class="inline-block bg-pharmacy-yellow text-gray-900 px-8 py-3 rounded-lg hover:bg-pharmacy-yellow-dark font-semibold">
                Continue Shopping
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

