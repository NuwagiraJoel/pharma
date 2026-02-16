@php
    $storeName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care');
    $storePhone = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_phone', '+00 123-456-789');
    $freeDeliveryThreshold = \App\Modules\Ecommerce\Models\EcommerceSetting::get('free_delivery_threshold', '100');
    $currency = \App\Models\Setting::get('currency', 'USD');
    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    $companyLogo = \App\Models\Setting::get('company_logo');
    $logoUrl = \App\Helpers\AssetHelper::publicStorageUrl($companyLogo);
@endphp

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
    @if(isset($categories) && $categories->count() > 0)
    <div class="hidden md:block bg-gray-100 border-t storefront-desktop-categories">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between py-3 overflow-x-auto">
                <div class="flex items-center space-x-1 min-w-fit flex-shrink-0">
                    <a href="{{ route('home') }}#categories" class="flex items-center space-x-1 px-4 py-2 bg-primary-brand text-white rounded-lg hover:bg-primary-brand/90 transition whitespace-nowrap" style="background-color: #0E9D58;">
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
                </div>
            </div>
        </div>
    </div>
    @endif
</nav>

@once
<style>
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
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggle = document.getElementById('lang-toggle');
        const menu = document.getElementById('lang-menu');
        if (!toggle || !menu) {
            return;
        }

        toggle.addEventListener('click', (event) => {
            event.preventDefault();
            menu.classList.toggle('hidden');
        });

        document.addEventListener('click', (event) => {
            if (!toggle.contains(event.target) && !menu.contains(event.target)) {
                menu.classList.add('hidden');
            }
        });
    });
</script>
@endonce
