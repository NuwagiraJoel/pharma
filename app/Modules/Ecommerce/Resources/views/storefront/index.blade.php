<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care') }} - {{ __('Your Trusted Health Partner') }}</title>
    
    @php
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
    <style>
        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }
        /* Banner text container - ensure text stays within bounds */
        .banner-text-box {
            word-wrap: break-word;
            overflow-wrap: break-word;
            hyphens: auto;
        }
        .banner-text-box h2,
        .banner-text-box p {
            overflow: hidden;
            word-break: break-word;
        }
        /* Banner image positioning - focus on center-left area (where products are highlighted) */
        .object-center-left {
            object-position: 30% center;
        }
        @media (min-width: 768px) {
            .object-center-left {
                object-position: 25% center;
            }
        }
        @media (min-width: 1024px) {
            .object-center-left {
                object-position: 20% center;
            }
        }
        /* Mobile bottom navigation spacing */
        @media (max-width: 767px) {
            body {
                padding-bottom: 80px;
            }
            /* Safe area for devices with notches */
            .safe-area-bottom {
                padding-bottom: env(safe-area-inset-bottom, 0);
            }
        }
        /* Mobile bottom nav active state */
        .mobile-nav-active {
            color: #0E9D58;
        }
        @media (min-width: 768px) {
            .storefront-desktop-nav,
            .storefront-desktop-categories {
                display: block !important;
            }
        }
        @media (max-width: 767px) {
            .storefront-desktop-nav,
            .storefront-desktop-categories {
                display: none !important;
            }
        }
    </style>
    @php
        $storeName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care');
        $storeTagline = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_tagline', 'Your Trusted Health Partner');
        $storePhone = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_phone', '+00 123-456-789');
        $storeEmail = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_email', 'info@pharmacycare.com');
        $storeAddress = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_address', '');
        $storeHours = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_opening_hours', 'Monday – Friday: 9:00-20:00\nSaturday: 11:00 – 15:00');
        $freeDeliveryThreshold = \App\Modules\Ecommerce\Models\EcommerceSetting::get('free_delivery_threshold', '100');
        $newsletterEnabled = \App\Modules\Ecommerce\Models\EcommerceSetting::get('newsletter_enabled', '1');
        $newsletterDiscount = \App\Modules\Ecommerce\Models\EcommerceSetting::get('newsletter_discount', '10');
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    @endphp
</head>
<body class="bg-gray-50" x-data="{ cartOpen: false, searchOpen: false, mobileMenuOpen: false }">
    <!-- Top Bar -->
    <div class="bg-pharmacy-yellow text-gray-900 py-2 text-xs md:text-sm" style="background-color: #F8B803;">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center">
                <div class="flex items-center gap-2 md:gap-4">
                    <span class="hidden sm:inline"><i class="fas fa-phone mr-2"></i>{{ __('Need Help?') }} {{ $storePhone }}</span>
                    <span class="sm:hidden"><i class="fas fa-phone mr-1"></i>{{ __('Help') }}</span>
                </div>
                <div class="flex items-center gap-2 md:gap-4">
                    <span class="text-xs md:text-sm">{{ __('Free delivery over') }} {{ $currencySymbol }}{{ $freeDeliveryThreshold }}</span>
                    <span class="hidden md:inline">|</span>
                    <a href="{{ route('return-policy') }}" class="hover:underline text-xs md:text-sm hidden sm:inline">{{ __('Easy return policy') }}</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Logo Section (visible only on mobile) -->
    <div class="md:hidden bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 py-4">
            <div class="flex items-center justify-center">
                <a href="{{ route('home') }}" class="flex items-center space-x-3">
                    @php
                        $logoUrl = \App\Helpers\AssetHelper::publicStorageUrl($companyLogo);
                    @endphp
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $storeName }}" class="h-16 w-auto max-w-[250px] object-contain">
                    @else
                        <div class="w-16 h-16 bg-pharmacy-yellow rounded-lg flex items-center justify-center">
                            <i class="fas fa-heartbeat text-gray-900 text-3xl"></i>
                        </div>
                        <span class="text-3xl font-bold text-gray-900">{{ $storeName }}</span>
                    @endif
                </a>
            </div>
        </div>
    </div>

    <!-- Mobile Search Bar (visible only on mobile) -->
    <div class="md:hidden bg-white border-b border-gray-200 px-4 py-3">
        <form method="GET" action="{{ route('home') }}" class="w-full flex">
            <input type="text" name="search" placeholder="{{ __('Search for medicines, health products...') }}" 
                class="flex-1 px-4 py-3 border border-gray-300 rounded-l-lg focus:outline-none focus:ring-2 focus:ring-primary-brand text-base">
            <button type="submit" class="bg-pharmacy-yellow text-gray-900 px-6 py-3 rounded-r-lg hover:bg-pharmacy-yellow-dark font-semibold" style="background-color: #F8B803;">
                <i class="fas fa-search text-lg"></i>
            </button>
        </form>
    </div>

    <!-- Main Navigation (Desktop) -->
    <nav class="hidden md:block bg-white shadow-md sticky top-0 z-50 storefront-desktop-nav">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <!-- Logo -->
                <div class="flex items-center">
                    <a href="{{ route('home') }}" class="flex items-center space-x-2">
                        @php
                            $logoUrl = \App\Helpers\AssetHelper::publicStorageUrl($companyLogo);
                        @endphp
                        @if($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ $storeName }}" class="h-12 w-auto max-w-[200px] object-contain">
                        @else
                            <div class="w-12 h-12 bg-pharmacy-yellow rounded-lg flex items-center justify-center">
                                <i class="fas fa-heartbeat text-gray-900 text-2xl"></i>
                            </div>
                            <span class="text-2xl font-bold text-gray-900">{{ $storeName }}</span>
                        @endif
                    </a>
                </div>

                <!-- Search Bar -->
                <div class="flex flex-1 max-w-2xl mx-4 md:mx-8">
                    <form method="GET" action="{{ route('home') }}" class="w-full flex">
                        <input type="text" name="search" placeholder="{{ __('Search for medicines, health products...') }}" 
                            class="flex-1 px-4 py-2 border border-gray-300 rounded-l-lg focus:outline-none focus:ring-2 focus:ring-primary-brand">
                        <button type="submit" class="bg-pharmacy-yellow text-gray-900 px-6 py-2 rounded-r-lg hover:bg-pharmacy-yellow-dark font-semibold" style="background-color: #F8B803;">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>

                <!-- Right Icons -->
                <div class="flex items-center gap-4">
                    @if(isset($activeLanguages) && $activeLanguages->count() > 0)
                    <div class="relative">
                        <button type="button"
                            id="lang-toggle"
                            class="inline-flex items-center justify-center w-10 h-10 rounded-lg bg-gradient-to-r from-yellow-400 to-yellow-500 hover:from-yellow-500 hover:to-yellow-600 text-gray-900 transition-all shadow-md hover:shadow-lg"
                            title="{{ __('Change Language') }}">
                                @php
                                    $currentIconUrl = isset($currentLanguage) && $currentLanguage && $currentLanguage->icon
                                        ? \App\Helpers\AssetHelper::publicStorageUrl($currentLanguage->icon)
                                        : null;
                                @endphp
                                @if($currentIconUrl)
                                <img src="{{ $currentIconUrl }}"
                                    alt="{{ $currentLanguage->name }}"
                                    class="w-5 h-5 object-contain rounded">
                                @else
                                <i class="fas fa-language text-xl"></i>
                            @endif
                        </button>
                        <div id="lang-menu"
                            class="absolute right-0 mt-2 w-44 bg-white rounded-lg shadow-lg border border-gray-200 z-50 hidden">
                            @foreach($activeLanguages as $lang)
                            <form method="POST" action="{{ route('language.switch') }}">
                                @csrf
                                <input type="hidden" name="language" value="{{ $lang->code }}">
                                <button type="submit"
                                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 flex items-center gap-2 {{ app()->getLocale() === $lang->code ? 'bg-gray-100' : '' }}">
                                @php
                                    $langIconUrl = $lang->icon ? \App\Helpers\AssetHelper::publicStorageUrl($lang->icon) : null;
                                @endphp
                                @if($langIconUrl)
                                        <img src="{{ $langIconUrl }}"
                                            alt="{{ $lang->name }}"
                                            class="w-5 h-5 object-contain rounded">
                                    @else
                                        <span class="text-xs font-bold">{{ strtoupper($lang->code) }}</span>
                                    @endif
                                    <span>{{ $lang->name }} ({{ strtoupper($lang->code) }})</span>
                                </button>
                            </form>
                            @endforeach
                        </div>
                    </div>
                    @endif
                    @auth
                    <a href="{{ route('customer.dashboard') }}" class="inline-flex items-center justify-center w-10 h-10 rounded-lg bg-gradient-to-r from-yellow-400 to-yellow-500 hover:from-yellow-500 hover:to-yellow-600 text-gray-900 transition-all shadow-md hover:shadow-lg" title="{{ __('My Account') }}">
                        <i class="fas fa-user-circle text-xl"></i>
                    </a>
                    @else
                    <a href="{{ route('customer.login') }}" class="inline-flex items-center justify-center w-10 h-10 rounded-lg bg-gradient-to-r from-yellow-400 to-yellow-500 hover:from-yellow-500 hover:to-yellow-600 text-gray-900 transition-all shadow-md hover:shadow-lg" title="{{ __('Login') }}">
                        <i class="fas fa-user text-xl"></i>
                    </a>
                    @endauth
                    <a href="{{ route('cart.index') }}" class="relative inline-flex items-center justify-center w-10 h-10 rounded-lg bg-gradient-to-r from-yellow-400 to-yellow-500 hover:from-yellow-500 hover:to-yellow-600 text-gray-900 transition-all shadow-md hover:shadow-lg">
                        <i class="fas fa-shopping-cart text-xl"></i>
                        <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                            {{ count(session('cart', [])) }}
                        </span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Category Navigation (Desktop Only) -->
        <div class="hidden md:block bg-gray-100 border-t storefront-desktop-categories">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between py-3 overflow-x-auto">
                    <div class="flex items-center space-x-1 min-w-fit flex-shrink-0">
                        <a href="#categories" class="flex items-center space-x-1 px-4 py-2 bg-primary-brand text-white rounded-lg hover:bg-primary-brand/90 transition whitespace-nowrap" style="background-color: #0E9D58;">
                            <i class="fas fa-th-large"></i>
                            <span class="font-semibold">{{ __('All Categories') }}</span>
                        </a>
                    </div>
                    <div class="flex items-center space-x-4 lg:space-x-6 overflow-x-auto scrollbar-hide ml-4">
                        @foreach($categories->take(8) as $category)
                        <a href="{{ route('category.show', $category) }}" 
                            class="flex items-center space-x-2 px-3 py-2 text-gray-700 hover:text-primary-brand hover:bg-white rounded-lg transition whitespace-nowrap font-medium">
                            <i class="fas {{ $category->icon ?? 'fa-pills' }} text-sm"></i>
                            <span>{{ $category->name }}</span>
                            <span class="text-xs bg-gray-200 px-2 py-0.5 rounded-full">{{ $category->products_count }}</span>
                        </a>
                        @endforeach
                        @if($categories->count() > 8)
                        <div class="relative group">
                            <button class="flex items-center space-x-2 px-3 py-2 text-gray-700 hover:text-primary-brand font-medium whitespace-nowrap">
                                <span>{{ __('More') }}</span>
                                <i class="fas fa-chevron-down text-xs"></i>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 hidden group-hover:block z-50">
                                @foreach($categories->skip(8) as $category)
                                <a href="{{ route('category.show', $category) }}" 
                                    class="flex items-center space-x-2 px-4 py-2 text-gray-700 hover:bg-gray-50 hover:text-primary-brand">
                                    <i class="fas {{ $category->icon ?? 'fa-pills' }} text-sm"></i>
                                    <span>{{ $category->name }}</span>
                                </a>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Banners Slider -->
    @if(isset($heroBanners) && $heroBanners->count() > 0)
    @php
        // Filter banners that have at least one image and verify the image file exists
        $bannersWithImages = $heroBanners->filter(function($banner) {
            // Check if banner has image paths
            $hasImagePath = $banner->image_path_desktop || $banner->image_path_tablet || 
                           $banner->image_path_mobile || $banner->image_path;
            
            if (!$hasImagePath) {
                \Log::warning('Banner filtered out: No image paths', ['banner_id' => $banner->id]);
                return false;
            }
            
            // Verify at least one image file actually exists
            $imagePaths = array_filter([
                $banner->image_path_desktop,
                $banner->image_path_tablet,
                $banner->image_path_mobile,
                $banner->image_path
            ]);
            
            foreach ($imagePaths as $path) {
                $fullPath = storage_path('app/public/' . str_replace('/', DIRECTORY_SEPARATOR, $path));
                if (file_exists($fullPath)) {
                    \Log::info('Banner included: Valid image file found', [
                        'banner_id' => $banner->id,
                        'image_path' => $path,
                        'full_path' => $fullPath
                    ]);
                    return true;
                }
            }
            
            \Log::warning('Banner filtered out: No valid image files found', [
                'banner_id' => $banner->id,
                'image_paths' => $imagePaths
            ]);
            return false;
        });
        
        \Log::info('Banner filtering complete', [
            'total_hero_banners' => $heroBanners->count(),
            'banners_with_images' => $bannersWithImages->count(),
            'banner_ids' => $bannersWithImages->pluck('id')->toArray()
        ]);
    @endphp
    @if($bannersWithImages->count() > 0)
    <section class="relative w-full" style="position: relative; width: 100%; overflow: hidden;">
        <div class="overflow-hidden" style="width: 100%; position: relative;">
            <div class="flex transition-transform duration-500 ease-in-out" id="banner-slider" style="width: {{ $bannersWithImages->count() * 100 }}vw; display: flex; transform: translateX(0%);" data-banner-count="{{ $bannersWithImages->count() }}">
                @foreach($bannersWithImages as $index => $banner)
                <div class="flex-shrink-0 relative overflow-hidden" style="width: 100vw; flex: 0 0 100vw; max-height: 600px;" data-banner-id="{{ $banner->id }}" data-banner-index="{{ $index }}">
                    @if($banner->link_url)
                    <a href="{{ $banner->link_url }}" onclick="trackBannerClick({{ $banner->id }})">
                    @endif
                        @php
                            // Determine the best fallback image (priority: mobile > tablet > desktop > fallback)
                            $fallbackImage = $banner->image_path_mobile ?? 
                                            $banner->image_path_tablet ?? 
                                            $banner->image_path_desktop ?? 
                                            $banner->image_path;
                        @endphp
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
                            @if($fallbackImage)
                            <img src="{{ \App\Helpers\AssetHelper::safeImage($fallbackImage) }}" 
                                alt="{{ $banner->title }}" 
                                class="w-full h-[400px] md:h-[400px] lg:h-[600px] object-cover object-center-left" 
                                style="max-width: 100vw; max-height: 600px; width: 100%;"
                                onerror="this.onerror=null; this.src='{{ asset('images/products/default-medicine.png') }}'; this.style.backgroundColor='#f3f4f6';">
                            @else
                            {{-- Fallback if no images at all --}}
                            <div class="w-full h-[400px] md:h-[400px] lg:h-[600px] bg-gray-200 flex items-center justify-center">
                                <span class="text-gray-400 text-lg">{{ __('No image available') }}</span>
                            </div>
                            @endif
                        </picture>
                    @if($banner->link_url)
                    </a>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @if($bannersWithImages->count() > 1)
        <div class="absolute bottom-2 left-1/2 transform -translate-x-1/2 flex space-x-2 z-20">
            @foreach($bannersWithImages as $index => $banner)
            <button onclick="goToSlide({{ $index }})" 
                class="w-3 h-3 rounded-full bg-white opacity-50 hover:opacity-100 transition" 
                id="banner-dot-{{ $index }}"></button>
            @endforeach
        </div>
        @endif
    </section>
    @else
    <!-- No banners with images, show default -->
    @endif
    @else
    <!-- Default Hero Banner -->
    <section class="bg-gradient-to-r from-pharmacy-yellow to-pharmacy-yellow-dark text-gray-900 py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-5xl font-bold mb-4">{{ $storeTagline }}</h1>
                <p class="text-xl mb-8">{{ __('Quality medicines and healthcare products delivered to your doorstep') }}</p>
                <div class="flex justify-center gap-4">
                    <a href="#products" class="bg-gray-900 text-white px-8 py-3 rounded-lg font-semibold hover:bg-gray-800">
                        {{ __('Shop Now') }}
                    </a>
                    <a href="#categories" class="border-2 border-gray-900 text-gray-900 px-8 py-3 rounded-lg font-semibold hover:bg-gray-900 hover:text-white">
                        {{ __('Browse Categories') }}
                    </a>
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- Best Selling Products -->
    <section id="products" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">{{ __('Best Selling Products') }}</h2>
                <p class="text-gray-600 mt-2">{{ __('Top-rated health and wellness products') }}</p>
            </div>
            <a href="#categories" class="text-primary-brand font-semibold hover:underline">
                {{ __('View All') }} <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @forelse($featuredProducts as $product)
            <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition-all duration-300 group">
                <div class="relative">
                    @if($product->ecommerceProduct && $product->ecommerceProduct->image)
                    <img src="{{ \App\Helpers\AssetHelper::safeImage($product->ecommerceProduct->image) }}" alt="{{ $product->name }}" 
                        class="w-full h-64 object-cover group-hover:scale-105 transition-transform duration-300">
                    @else
                    <div class="w-full h-64 bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                        <i class="fas fa-pills text-6xl text-gray-400"></i>
                    </div>
                    @endif
                    @if($product->stock > 0)
                    <span class="absolute top-2 left-2 bg-green-500 text-white text-xs px-2 py-1 rounded">{{ __('In Stock') }}</span>
                    @else
                    <span class="absolute top-2 left-2 bg-red-500 text-white text-xs px-2 py-1 rounded">{{ __('Out of Stock') }}</span>
                    @endif
                </div>
                <div class="p-4">
                    <p class="text-sm text-gray-500 mb-1">{{ $product->category->name ?? __('Uncategorized') }}</p>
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
                        <span class="text-sm text-gray-500">{{ __('Availability') }}: {{ $product->stock }} {{ __('In Stock') }}</span>
                    </div>
                    <form method="POST" action="{{ route('cart.add') }}">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" 
                            class="w-full bg-pharmacy-yellow text-gray-900 py-2 rounded-lg hover:bg-pharmacy-yellow-dark transition-colors font-semibold flex items-center justify-center gap-2"
                            {{ $product->stock <= 0 ? 'disabled' : '' }}>
                            <i class="fas fa-shopping-cart"></i>
                            {{ __('Add to cart') }}
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="col-span-4 text-center py-12">
                <i class="fas fa-box-open text-6xl text-gray-300 mb-4"></i>
                <p class="text-gray-600 text-lg">{{ __('No products available yet') }}</p>
                <p class="text-gray-500 text-sm mt-2">{{ __('Products will appear here once added by admin') }}</p>
            </div>
            @endforelse
        </div>
    </section>

    <!-- Categories Section -->
    <section id="categories" class="bg-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-gray-900 mb-3">{{ __('Shop By Categories') }}</h2>
                <p class="text-gray-600 text-lg">{{ __('Browse our wide range of health and wellness categories') }}</p>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-6">
                @foreach($categories as $category)
                <a href="{{ route('category.show', $category) }}" 
                    class="group bg-gradient-to-br from-white to-gray-50 rounded-xl p-6 text-center hover:shadow-xl transition-all duration-300 border-2 border-gray-100 hover:border-primary-brand hover:-translate-y-1 overflow-hidden">
                    @if($category->image)
                    <div class="w-20 h-20 rounded-2xl overflow-hidden mx-auto mb-4">
                        <img src="{{ \App\Helpers\AssetHelper::safeImage($category->image) }}" alt="{{ $category->name }}" 
                            class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300">
                    </div>
                    @else
                    <div class="w-20 h-20 bg-gradient-to-br from-pharmacy-yellow/20 to-primary-brand/10 rounded-2xl flex items-center justify-center mx-auto mb-4 group-hover:from-pharmacy-yellow group-hover:to-primary-brand transition-all duration-300">
                        <i class="fas {{ $category->icon ?? 'fa-pills' }} text-3xl text-primary-brand group-hover:text-white transition-colors"></i>
                    </div>
                    @endif
                    <h3 class="font-bold text-gray-900 mb-2 group-hover:text-primary-brand transition-colors">{{ $category->name }}</h3>
                    <p class="text-sm text-gray-500 font-medium">{{ $category->products_count }} {{ $category->products_count == 1 ? __('product') : __('products') }}</p>
                </a>
                @endforeach
            </div>
        </div>
    </section>

    <!-- All Products Section -->
    <section id="all-products" class="bg-gray-50 py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-gray-900 mb-3">{{ __('All Products') }}</h2>
                <p class="text-gray-600 text-lg">{{ __('Explore our complete collection of health and wellness products') }}</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @forelse($allProducts as $product)
                <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition-all duration-300 group">
                    <div class="relative">
                        @if($product->ecommerceProduct && $product->ecommerceProduct->image)
                        <img src="{{ \App\Helpers\AssetHelper::safeImage($product->ecommerceProduct->image) }}" alt="{{ $product->name }}" 
                            class="w-full h-64 object-cover group-hover:scale-105 transition-transform duration-300">
                        @else
                        <div class="w-full h-64 bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                            <i class="fas fa-pills text-6xl text-gray-400"></i>
                        </div>
                        @endif
                        @if($product->stock > 0)
                        <span class="absolute top-2 left-2 bg-green-500 text-white text-xs px-2 py-1 rounded">{{ __('In Stock') }}</span>
                        @else
                        <span class="absolute top-2 left-2 bg-red-500 text-white text-xs px-2 py-1 rounded">{{ __('Out of Stock') }}</span>
                        @endif
                    </div>
                    <div class="p-4">
                        <p class="text-sm text-gray-500 mb-1">{{ $product->category->name ?? __('Uncategorized') }}</p>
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
                            <span class="text-sm text-gray-500">{{ __('Stock') }}: {{ $product->stock }}</span>
                        </div>
                        <form method="POST" action="{{ route('cart.add') }}">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" 
                                class="w-full bg-pharmacy-yellow text-gray-900 py-2 rounded-lg hover:bg-pharmacy-yellow-dark transition-colors font-semibold flex items-center justify-center gap-2"
                                {{ $product->stock <= 0 ? 'disabled' : '' }}>
                                <i class="fas fa-shopping-cart"></i>
                                {{ __('Add to cart') }}
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="col-span-4 text-center py-12">
                    <i class="fas fa-box-open text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-600 text-lg">{{ __('No products available yet') }}</p>
                    <p class="text-gray-500 text-sm mt-2">{{ __('Products will appear here once added by admin') }}</p>
                </div>
                @endforelse
            </div>
            
            <!-- Pagination -->
            @if($allProducts->hasPages())
            <div class="mt-8 flex justify-center">
                {{ $allProducts->links() }}
            </div>
            @endif
        </div>
    </section>

    <!-- Features Section -->
    <section class="bg-gray-50 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @php
                    // Feature Card 1
                    $feature1Enabled = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_1_enabled', '1') === '1';
                    $feature1Title = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_1_title', 'Free delivery over {{amount}}');
                    $feature1Description = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_1_description', 'Get free shipping on orders above {{amount}}');
                    $feature1Icon = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_1_icon', 'fas fa-truck');
                    $feature1BgColor = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_1_bg_color', 'bg-green-100');
                    $feature1Title = str_replace('{{amount}}', $currencySymbol . $freeDeliveryThreshold, $feature1Title);
                    $feature1Description = str_replace('{{amount}}', $currencySymbol . $freeDeliveryThreshold, $feature1Description);
                    
                    // Feature Card 2
                    $feature2Enabled = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_2_enabled', '1') === '1';
                    $feature2Title = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_2_title', 'Easy return policy');
                    $feature2Description = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_2_description', '30-day return guarantee on all products');
                    $feature2Icon = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_2_icon', 'fas fa-undo');
                    $feature2BgColor = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_2_bg_color', 'bg-blue-100');
                    
                    // Feature Card 3
                    $feature3Enabled = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_3_enabled', '1') === '1';
                    $feature3Title = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_3_title', '100% Money back');
                    $feature3Description = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_3_description', 'Satisfaction guaranteed or your money back');
                    $feature3Icon = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_3_icon', 'fas fa-money-bill-wave');
                    $feature3BgColor = \App\Modules\Ecommerce\Models\EcommerceSetting::get('feature_3_bg_color', 'bg-yellow-100');
                @endphp
                
                @if($feature1Enabled)
                <div class="bg-white rounded-lg p-6 text-center shadow-sm">
                    <div class="w-16 h-16 {{ $feature1BgColor }} rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="{{ $feature1Icon }} text-2xl text-primary-brand"></i>
                    </div>
                    <h3 class="font-semibold text-lg mb-2">{{ $feature1Title }}</h3>
                    <p class="text-gray-600 text-sm">{{ $feature1Description }}</p>
                </div>
                @endif
                
                @if($feature2Enabled)
                <div class="bg-white rounded-lg p-6 text-center shadow-sm">
                    <div class="w-16 h-16 {{ $feature2BgColor }} rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="{{ $feature2Icon }} text-2xl text-primary-brand"></i>
                    </div>
                    <h3 class="font-semibold text-lg mb-2">{{ $feature2Title }}</h3>
                    <p class="text-gray-600 text-sm">{{ $feature2Description }}</p>
                </div>
                @endif
                
                @if($feature3Enabled)
                <div class="bg-white rounded-lg p-6 text-center shadow-sm">
                    <div class="w-16 h-16 {{ $feature3BgColor }} rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="{{ $feature3Icon }} text-2xl text-primary-brand"></i>
                    </div>
                    <h3 class="font-semibold text-lg mb-2">{{ $feature3Title }}</h3>
                    <p class="text-gray-600 text-sm">{{ $feature3Description }}</p>
                </div>
                @endif
            </div>
        </div>
    </section>

    <!-- Newsletter -->
    @if($newsletterEnabled)
    <section class="bg-pharmacy-yellow text-gray-900 py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl font-bold mb-4">{{ __('Join our Newsletter & get') }} {{ $currencySymbol }}{{ $newsletterDiscount }} {{ __('discount for your first order!') }}</h2>
            <p class="text-gray-700 mb-6">{{ __('Get E-mail updates about our latest shop and special offers.') }}</p>
            <form class="flex flex-col sm:flex-row gap-3 max-w-md mx-auto">
                <input type="email" placeholder="{{ __('Enter your email') }}" 
                    class="flex-1 px-4 py-3 rounded-lg text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900">
                <button type="submit" class="bg-gray-900 text-white px-6 py-3 rounded-lg font-semibold hover:bg-gray-800">
                    {{ __('Subscribe') }}
                </button>
            </form>
        </div>
    </section>
    @endif

    <!-- Mobile Bottom Navigation Bar -->
    <div class="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 shadow-2xl z-50 safe-area-bottom">
        <div class="flex items-center justify-around py-2">
            <!-- Home -->
            <a href="{{ route('home') }}" class="flex flex-col items-center justify-center px-3 py-2 text-gray-600 hover:text-primary-brand transition-colors {{ request()->routeIs('home') || (request()->routeIs('product.show') || request()->routeIs('category.show')) ? 'text-primary-brand' : '' }}">
                <i class="fas fa-home text-xl md:text-2xl mb-1"></i>
                <span class="text-xs font-medium">{{ __('Home') }}</span>
            </a>
            
            <!-- All Products -->
            <a href="{{ route('home') }}#all-products" onclick="event.preventDefault(); document.getElementById('all-products').scrollIntoView({behavior: 'smooth'});" class="flex flex-col items-center justify-center px-3 py-2 text-gray-600 hover:text-primary-brand transition-colors">
                <i class="fas fa-th-large text-xl md:text-2xl mb-1"></i>
                <span class="text-xs font-medium">{{ __('Products') }}</span>
            </a>
            
            <!-- Cart -->
            <a href="{{ route('cart.index') }}" class="relative flex flex-col items-center justify-center px-3 py-2 text-gray-600 hover:text-primary-brand transition-colors {{ request()->routeIs('cart.*') ? 'text-primary-brand' : '' }}">
                <i class="fas fa-shopping-cart text-xl md:text-2xl mb-1"></i>
                @php
                    $cartCount = count(session('cart', []));
                @endphp
                @if($cartCount > 0)
                <span class="absolute top-0 right-1 bg-red-500 text-white text-xs rounded-full min-w-[18px] h-[18px] flex items-center justify-center font-bold px-1">
                    {{ $cartCount > 99 ? '99+' : $cartCount }}
                </span>
                @endif
                <span class="text-xs font-medium">{{ __('Cart') }}</span>
            </a>
            
            <!-- Login/Account -->
            @auth
            <a href="{{ route('customer.dashboard') }}" class="flex flex-col items-center justify-center px-3 py-2 text-gray-600 hover:text-primary-brand transition-colors {{ request()->routeIs('customer.*') ? 'text-primary-brand' : '' }}">
                <i class="fas fa-user-circle text-xl md:text-2xl mb-1"></i>
                <span class="text-xs font-medium">{{ __('Account') }}</span>
            </a>
            @else
            <a href="{{ route('customer.login') }}" class="flex flex-col items-center justify-center px-3 py-2 text-gray-600 hover:text-primary-brand transition-colors {{ request()->routeIs('customer.login') || request()->routeIs('customer.register') ? 'text-primary-brand' : '' }}">
                <i class="fas fa-user text-xl md:text-2xl mb-1"></i>
                <span class="text-xs font-medium">{{ __('Login') }}</span>
            </a>
            @endauth
        </div>
    </div>

    <!-- Add bottom padding for mobile navigation -->
    <div class="md:hidden h-20"></div>

    <!-- Footer -->
    @include('ecommerce::storefront.partials.footer')

    <!-- Banner Slider Script -->
    @if(isset($bannersWithImages) && $bannersWithImages && $bannersWithImages->count() > 1)
    <script>
        let currentSlide = 0;
        const totalSlides = {{ $bannersWithImages->count() }};

        function goToSlide(index) {
            currentSlide = index;
            const slider = document.getElementById('banner-slider');
            if (slider) {
                // Move by 100vw for each slide (each banner is 100vw wide)
                slider.style.transform = `translateX(-${index * 100}vw)`;
            }
            
            // Update dots
            for (let i = 0; i < totalSlides; i++) {
                const dot = document.getElementById(`banner-dot-${i}`);
                if (dot) {
                    dot.style.opacity = i === index ? '1' : '0.5';
                }
            }
        }

        // Auto-slide every 5 seconds
        if (totalSlides > 1) {
            setInterval(() => {
                currentSlide = (currentSlide + 1) % totalSlides;
                goToSlide(currentSlide);
            }, 5000);

            // Initialize first dot
            if (document.getElementById('banner-dot-0')) {
                document.getElementById('banner-dot-0').style.opacity = '1';
            }
        }

        // Track banner clicks
        function trackBannerClick(bannerId) {
            fetch(`/api/ecommerce/banners/${bannerId}/click`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json'
                }
        }
    </script>
    @endif

    <script>
        (function () {
            const toggle = document.getElementById('lang-toggle');
            const menu = document.getElementById('lang-menu');

            if (!toggle || !menu) {
                return;
            }

            toggle.addEventListener('click', function (event) {
                event.stopPropagation();
                menu.classList.toggle('hidden');
            });

            menu.addEventListener('click', function (event) {
                event.stopPropagation();
            });

            document.addEventListener('click', function () {
                if (!menu.classList.contains('hidden')) {
                    menu.classList.add('hidden');
                }
            });
        })();
    </script>

    {{-- WhatsApp Floating Button --}}
    @include('ecommerce::storefront.partials.whatsapp-button')
</body>
</html>

