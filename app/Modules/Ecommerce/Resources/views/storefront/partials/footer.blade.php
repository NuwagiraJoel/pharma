@php
    $storeName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Medicine Care Pharmacy');
    $storePhone = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_phone', '+1 (800) PHARMA-01');
    $storeEmail = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_email', 'info@pharmacycare.com');
    $storeAddress = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_address', '123 Pharmacy Street, Health City, HC 12345');
    $storeHours = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_opening_hours', 'Mon-Fri, 9am-5pm EST');
    $currency = \App\Models\Setting::get('currency', 'USD');
    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    
    // Social media links - dynamic from Ecommerce settings
    $socialFacebook = \App\Modules\Ecommerce\Models\EcommerceSetting::get('social_facebook', '');
    $socialInstagram = \App\Modules\Ecommerce\Models\EcommerceSetting::get('social_instagram', '');
    $socialTikTok = \App\Modules\Ecommerce\Models\EcommerceSetting::get('social_tiktok', '');
    $socialLinkedIn = \App\Modules\Ecommerce\Models\EcommerceSetting::get('social_linkedin', '');
@endphp

<footer class="bg-gray-50">
    <!-- Contextual Band - Security Badges -->
    <div class="bg-white border-b border-gray-200 py-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-center gap-6 md:gap-8">
                <!-- Secure SSL Checkout -->
                <div class="flex items-center gap-2 text-green-600">
                    <i class="fas fa-lock text-xl"></i>
                    <span class="text-sm font-medium">Secure SSL Checkout</span>
                </div>
                <!-- NABP Accredited -->
                <div class="flex items-center gap-2 text-green-600">
                    <i class="fas fa-shield-alt text-xl"></i>
                    <span class="text-sm font-medium">NABP Accredited Digital Pharmacy</span>
                </div>
                <!-- PCI DSS Compliant -->
                <div class="flex items-center gap-2 text-gray-600">
                    <i class="fas fa-credit-card text-xl"></i>
                    <span class="text-sm font-medium">PCI DSS Compliant</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Footer Content -->
    <div class="bg-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-12">
                <!-- Pharmacy Column -->
                <div>
                    <h4 class="text-gray-900 font-semibold text-lg mb-4">Pharmacy</h4>
                    <ul class="space-y-3 text-sm text-gray-600">
                        <li>
                            <a href="{{ route('home') }}" class="hover:text-purple-600 transition-colors">Online Refills</a>
                        </li>
                        <li>
                            <a href="{{ route('home') }}#categories" class="hover:text-purple-600 transition-colors">Shop by Category</a>
                        </li>
                        <li>
                            <a href="{{ route('about-us') }}" class="hover:text-purple-600 transition-colors">About Us</a>
                        </li>
                    </ul>
                </div>

                <!-- Support Column -->
                <div>
                    <h4 class="text-gray-900 font-semibold text-lg mb-4">Support</h4>
                    <ul class="space-y-3 text-sm text-gray-600">
                        <li>
                            <a href="{{ route('customer.orders.index') }}" class="hover:text-purple-600 transition-colors">Order Tracking</a>
                        </li>
                        <li>
                            <a href="{{ route('shipping-delivery') }}" class="hover:text-purple-600 transition-colors">Shipping & Delivery</a>
                        </li>
                        <li>
                            <a href="{{ route('return-policy') }}" class="hover:text-purple-600 transition-colors">Returns & Refunds</a>
                        </li>
                        <li>
                            <a href="{{ route('faq') }}" class="hover:text-purple-600 transition-colors">FAQ</a>
                        </li>
                    </ul>
                </div>

                <!-- Contact Column -->
                <div>
                    <h4 class="text-gray-900 font-semibold text-lg mb-4">Contact</h4>
                    <ul class="space-y-3 text-sm text-gray-600">
                        @if($storeAddress)
                        <li class="flex items-start gap-2">
                            <i class="fas fa-map-marker-alt text-purple-600 mt-1"></i>
                            <span>{{ $storeAddress }}</span>
                        </li>
                        @endif
                        @if($storePhone)
                        <li class="flex items-center gap-2">
                            <i class="fas fa-phone text-purple-600"></i>
                            <a href="tel:{{ $storePhone }}" class="hover:text-purple-600 transition-colors">{{ $storePhone }}</a>
                        </li>
                        @endif
                        @if($storeEmail)
                        <li class="flex items-center gap-2">
                            <i class="fas fa-envelope text-purple-600"></i>
                            <a href="mailto:{{ $storeEmail }}" class="hover:text-purple-600 transition-colors">{{ $storeEmail }}</a>
                        </li>
                        @endif
                    </ul>
                </div>

                <!-- Stay Connected Column -->
                <div>
                    <h4 class="text-gray-900 font-semibold text-lg mb-4">Stay Connected</h4>
                    <h5 class="text-gray-700 font-medium text-sm mb-4">Connect with social media</h5>
                    
                    @if($storeHours)
                    <p class="text-xs text-gray-600 mb-4">Pharmacist Available: {{ $storeHours }}</p>
                    @endif
                    
                    <!-- Social Media Icons -->
                    <div class="flex items-center gap-3 flex-wrap">
                        @if(!empty($socialFacebook))
                        <a href="{{ $socialFacebook }}" target="_blank" rel="noopener noreferrer" 
                            class="w-10 h-10 rounded-full bg-gray-100 hover:bg-purple-600 flex items-center justify-center transition-colors group"
                            title="Facebook">
                            <i class="fab fa-facebook-f text-gray-600 group-hover:text-white"></i>
                        </a>
                        @endif
                        
                        @if(!empty($socialInstagram))
                        <a href="{{ $socialInstagram }}" target="_blank" rel="noopener noreferrer" 
                            class="w-10 h-10 rounded-full bg-gray-100 hover:bg-purple-600 flex items-center justify-center transition-colors group"
                            title="Instagram">
                            <i class="fab fa-instagram text-gray-600 group-hover:text-white"></i>
                        </a>
                        @endif
                        
                        @if(!empty($socialTikTok))
                        <a href="{{ $socialTikTok }}" target="_blank" rel="noopener noreferrer" 
                            class="w-10 h-10 rounded-full bg-gray-100 hover:bg-purple-600 flex items-center justify-center transition-colors group"
                            title="TikTok">
                            <i class="fab fa-tiktok text-gray-600 group-hover:text-white"></i>
                        </a>
                        @endif
                        
                        @if(!empty($socialLinkedIn))
                        <a href="{{ $socialLinkedIn }}" target="_blank" rel="noopener noreferrer" 
                            class="w-10 h-10 rounded-full bg-gray-100 hover:bg-purple-600 flex items-center justify-center transition-colors group"
                            title="LinkedIn">
                            <i class="fab fa-linkedin-in text-gray-600 group-hover:text-white"></i>
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sub-footer Band - Payment Methods -->
    <div class="bg-gray-100 border-t border-gray-200 py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-center gap-4 md:gap-6">
                <!-- Payment Method Logos -->
                <div class="flex items-center gap-2 text-blue-600 font-semibold text-sm">
                    <i class="fab fa-cc-visa text-2xl"></i>
                    <span class="hidden sm:inline">VISA</span>
                </div>
                <div class="flex items-center gap-2 text-red-600 font-semibold text-sm">
                    <i class="fab fa-cc-mastercard text-2xl"></i>
                    <span class="hidden sm:inline">Mastercard</span>
                </div>
                <div class="flex items-center gap-2 text-orange-600 font-semibold text-sm">
                    <i class="fab fa-cc-discover text-2xl"></i>
                    <span class="hidden sm:inline">Discover</span>
                </div>
                <div class="flex items-center gap-2 text-blue-700 font-semibold text-sm">
                    <i class="fab fa-cc-amex text-2xl"></i>
                    <span class="hidden sm:inline">American Express</span>
                </div>
                <div class="flex items-center gap-2 text-green-600 font-semibold text-sm">
                    <i class="fas fa-lock text-xl"></i>
                    <span class="hidden sm:inline">SSL Secure</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Footer -->
    <div class="bg-white border-t border-gray-200 py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                <p class="text-sm text-gray-600">
                    Copyright © {{ date('Y') }} {{ $storeName }}. All Rights Reserved.
                </p>
                <div class="flex items-center gap-4 text-sm text-gray-600">
                    <a href="{{ route('privacy-policy') }}" class="hover:text-purple-600 transition-colors">Privacy Policy</a>
                    <span class="text-gray-300">|</span>
                    <a href="{{ route('terms-of-service') }}" class="hover:text-purple-600 transition-colors">Terms of Service</a>
                    <span class="text-gray-300">|</span>
                    <a href="{{ route('licensing-info') }}" class="hover:text-purple-600 transition-colors">Licensing Info</a>
                </div>
            </div>
        </div>
    </div>
</footer>


