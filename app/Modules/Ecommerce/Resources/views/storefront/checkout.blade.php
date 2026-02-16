<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Checkout - {{ \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care') }}</title>
    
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
<body class="bg-gray-50" x-data="{ prescriptionUploaded: false, prescriptionId: null }">
    @include('ecommerce::storefront.partials.header')

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="mb-8">
            <h1 class="text-3xl font-bold mb-2">Checkout</h1>
            <p class="text-gray-600">Complete your order below</p>
        </div>

        @if($errors->any())
        <div class="mb-6 bg-red-50 border border-red-200 rounded-lg p-4">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle text-red-600 mr-2"></i>
                <h3 class="text-red-800 font-semibold">Please fix the following errors:</h3>
            </div>
            <ul class="mt-2 list-disc list-inside text-red-700">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        @if(session('error'))
        <div class="mb-6 bg-red-50 border border-red-200 rounded-lg p-4">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle text-red-600 mr-2"></i>
                <span class="text-red-800">{{ session('error') }}</span>
            </div>
        </div>
        @endif

        <form method="POST" action="{{ route('checkout.store') }}" enctype="multipart/form-data" class="space-y-8">
            @csrf
            <input type="hidden" name="prescription_id" x-model="prescriptionId">
            @if($appliedCoupon)
            <input type="hidden" name="coupon_code" value="{{ $appliedCoupon->code }}">
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Left Column - Forms -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Prescription Upload -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold mb-4 flex items-center">
                            <i class="fas fa-file-medical text-pharmacy-yellow mr-2"></i>
                            Prescription Upload (Optional)
                        </h2>
                        <div x-show="!prescriptionUploaded" class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-primary-brand transition">
                            <input type="file" name="prescription_image" id="prescription_image" accept="image/*" class="hidden" @change="uploadPrescription($event)">
                            <label for="prescription_image" class="cursor-pointer">
                                <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-4"></i>
                                <p class="text-gray-600 mb-2">Click to upload prescription</p>
                                <p class="text-sm text-gray-500">PNG, JPG up to 5MB</p>
                            </label>
                        </div>
                        <div x-show="prescriptionUploaded" class="bg-green-50 border border-green-200 rounded-lg p-4 text-green-700">
                            <i class="fas fa-check-circle mr-2"></i>Prescription uploaded successfully
                        </div>
                    </div>

                    <!-- Shipping Information -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold mb-4 flex items-center">
                            <i class="fas fa-truck text-pharmacy-yellow mr-2"></i>
                            Shipping Information
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                                <input type="text" name="customer_name" required 
                                    value="{{ old('customer_name', $customerData['name'] ?? '') }}"
                                    class="w-full px-4 py-2 border {{ $errors->has('customer_name') ? 'border-red-500' : 'border-gray-300' }} rounded-lg focus:ring-2 focus:ring-pharmacy-yellow focus:border-transparent">
                                @error('customer_name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                                <input type="email" name="customer_email" required 
                                    value="{{ old('customer_email', $customerData['email'] ?? '') }}"
                                    class="w-full px-4 py-2 border {{ $errors->has('customer_email') ? 'border-red-500' : 'border-gray-300' }} rounded-lg focus:ring-2 focus:ring-pharmacy-yellow focus:border-transparent">
                                @error('customer_email')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Phone *</label>
                                <input type="text" name="customer_phone" required 
                                    value="{{ old('customer_phone', $customerData['phone'] ?? '') }}"
                                    class="w-full px-4 py-2 border {{ $errors->has('customer_phone') ? 'border-red-500' : 'border-gray-300' }} rounded-lg focus:ring-2 focus:ring-pharmacy-yellow focus:border-transparent">
                                @error('customer_phone')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">City *</label>
                                <input type="text" name="shipping_city" value="{{ old('shipping_city') }}" required 
                                    class="w-full px-4 py-2 border {{ $errors->has('shipping_city') ? 'border-red-500' : 'border-gray-300' }} rounded-lg focus:ring-2 focus:ring-pharmacy-yellow focus:border-transparent">
                                @error('shipping_city')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Address *</label>
                                <textarea name="shipping_address" rows="3" required 
                                    class="w-full px-4 py-2 border {{ $errors->has('shipping_address') ? 'border-red-500' : 'border-gray-300' }} rounded-lg focus:ring-2 focus:ring-pharmacy-yellow focus:border-transparent">{{ old('shipping_address') }}</textarea>
                                @error('shipping_address')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">State</label>
                                <input type="text" name="shipping_state" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-yellow focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Postal Code</label>
                                <input type="text" name="shipping_postal_code" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-yellow focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Country *</label>
                                <input type="text" name="shipping_country" value="{{ old('shipping_country', 'Bangladesh') }}" required 
                                    class="w-full px-4 py-2 border {{ $errors->has('shipping_country') ? 'border-red-500' : 'border-gray-300' }} rounded-lg focus:ring-2 focus:ring-pharmacy-yellow focus:border-transparent">
                                @error('shipping_country')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Shipping Zone</label>
                                <select name="shipping_rule_id" 
                                    id="shipping_rule_id"
                                    onchange="updateShippingCost()"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-yellow focus:border-transparent">
                                    <option value="">Select Zone (Optional)</option>
                                    @forelse($shippingRules as $rule)
                                    <option value="{{ $rule->id }}" data-cost="{{ $rule->base_cost }}" data-threshold="{{ $rule->free_shipping_threshold ?? 0 }}">{{ $rule->name }} - {{ $currencySymbol }}{{ number_format($rule->base_cost, 2) }}</option>
                                    @empty
                                    <option value="" disabled>No shipping zones available</option>
                                    @endforelse
                                </select>
                                <p class="mt-1 text-xs text-gray-500">If no zone is selected, shipping will be free</p>
                            </div>
                        </div>
                    </div>

                    <!-- Coupon Code -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold mb-4 flex items-center">
                            <i class="fas fa-tag text-pharmacy-yellow mr-2"></i>
                            Coupon Code
                        </h2>
                        <div class="flex gap-2">
                            <input type="text" 
                                id="coupon_code"
                                name="coupon_code"
                                value="{{ $appliedCoupon->code ?? '' }}"
                                placeholder="Enter coupon code" 
                                {{ $appliedCoupon ? 'disabled' : '' }}
                                class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-yellow focus:border-transparent">
                            @if(!$appliedCoupon)
                            <button type="button" 
                                onclick="applyCoupon()"
                                id="apply-coupon-btn"
                                class="px-6 py-2 bg-pharmacy-yellow text-gray-900 rounded-lg hover:bg-pharmacy-yellow-dark font-semibold">
                                Apply
                            </button>
                            @else
                            <button type="button" 
                                onclick="removeCoupon()"
                                class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600">
                                <i class="fas fa-times mr-2"></i>Remove
                            </button>
                            @endif
                        </div>
                        <div id="coupon-message" class="mt-2 text-sm hidden"></div>
                        @if($appliedCoupon)
                        <div class="mt-3 p-3 bg-green-50 border border-green-200 rounded-lg">
                            <p class="text-sm text-green-800">
                                <i class="fas fa-check-circle mr-2"></i>
                                Coupon <strong>{{ $appliedCoupon->code }}</strong> applied! 
                                You saved {{ $currencySymbol }}{{ number_format($couponDiscount, 2) }}
                            </p>
                        </div>
                        @endif
                    </div>

                    <!-- Payment Method -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold mb-4 flex items-center">
                            <i class="fas fa-credit-card text-pharmacy-yellow mr-2"></i>
                            Payment Method
                        </h2>
                        <div class="space-y-3">
                            @forelse($paymentGateways as $gateway)
                            <label class="flex items-center p-4 border-2 rounded-lg cursor-pointer hover:border-pharmacy-yellow transition {{ $gateway->gateway === 'cod' ? 'border-pharmacy-yellow bg-yellow-50' : 'border-gray-200' }}">
                                <input type="radio" name="payment_method" value="{{ $gateway->gateway }}" {{ $gateway->gateway === 'cod' ? 'checked' : '' }} class="mr-3" required>
                                <div class="flex-1">
                                    <span class="font-semibold">{{ $gateway->display_name }}</span>
                                    @if($gateway->gateway === 'cod')
                                    <p class="text-sm text-gray-600">Pay when you receive your order</p>
                                    @endif
                                </div>
                                <i class="fas fa-{{ $gateway->gateway === 'cod' ? 'money-bill-wave' : 'credit-card' }} text-pharmacy-yellow"></i>
                            </label>
                            @empty
                            <div class="p-4 border-2 border-red-300 rounded-lg bg-red-50">
                                <p class="text-red-800 font-semibold">No payment methods available. Please contact support.</p>
                            </div>
                            @endforelse
                        </div>
                        @error('payment_method')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Right Column - Order Summary -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-lg shadow-md p-6 sticky top-4">
                        <h2 class="text-xl font-bold mb-4">Order Summary</h2>
                        <div class="space-y-3 mb-4 pb-4 border-b">
                            @foreach($cartItems as $item)
                            <div class="flex justify-between text-sm">
                                <span>{{ $item['product']->name }} × {{ $item['quantity'] }}</span>
                                <span>{{ $currencySymbol }}{{ number_format($item['subtotal'], 2) }}</span>
                            </div>
                            @endforeach
                        </div>
                        <div class="space-y-2 mb-6">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Subtotal:</span>
                                <span>{{ $currencySymbol }}{{ number_format($subtotal, 2) }}</span>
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
                            @if(isset($couponDiscount) && $couponDiscount > 0)
                            <div class="flex justify-between text-green-600">
                                <span class="font-semibold">Coupon Discount:</span>
                                <span class="font-semibold">-{{ $currencySymbol }}{{ number_format($couponDiscount, 2) }}</span>
                            </div>
                            @endif
                            <div class="flex justify-between">
                                <span class="text-gray-600">Shipping:</span>
                                <span class="text-gray-600" id="shipping-cost-display">{{ $currencySymbol }}{{ number_format($shippingCost ?? 0, 2) }}</span>
                            </div>
                            <div class="flex justify-between font-bold text-xl pt-2 border-t">
                                <span>Total:</span>
                                <span class="text-pharmacy-yellow" id="total-display">{{ $currencySymbol }}{{ number_format($subtotal + ($shippingCost ?? 0) + $vatAmount + $taxAmount - (isset($couponDiscount) ? $couponDiscount : 0), 2) }}</span>
                            </div>
                        </div>
                        <button type="submit" 
                            class="w-full bg-pharmacy-yellow text-gray-900 py-3 rounded-lg hover:bg-pharmacy-yellow-dark transition-colors text-lg font-semibold flex items-center justify-center gap-2">
                            <i class="fas fa-lock"></i>
                            Place Order
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        // Shipping cost calculation
        function updateShippingCost() {
            const select = document.getElementById('shipping_rule_id');
            const selectedOption = select.options[select.selectedIndex];
            const subtotal = {{ $subtotal }};
            let shippingCost = 0;
            
            if (selectedOption.value) {
                const baseCost = parseFloat(selectedOption.getAttribute('data-cost')) || 0;
                const threshold = parseFloat(selectedOption.getAttribute('data-threshold')) || 0;
                
                if (threshold > 0 && subtotal >= threshold) {
                    shippingCost = 0; // Free shipping
                } else {
                    shippingCost = baseCost;
                }
            }
            
            // Update display
            const shippingDisplay = document.getElementById('shipping-cost-display');
            const totalDisplay = document.getElementById('total-display');
            
            if (shippingDisplay && totalDisplay) {
                const vatAmount = {{ $vatAmount }};
                const taxAmount = {{ $taxAmount }};
                const couponDiscount = {{ $couponDiscount ?? 0 }};
                const currencySymbol = '{{ $currencySymbol }}';
                
                shippingDisplay.textContent = currencySymbol + shippingCost.toFixed(2);
                
                const total = subtotal + shippingCost + vatAmount + taxAmount - couponDiscount;
                totalDisplay.textContent = currencySymbol + total.toFixed(2);
            }
        }

        // Coupon Application
        function applyCoupon() {
            const couponCode = document.getElementById('coupon_code').value;
            if (!couponCode) {
                showCouponMessage('Please enter a coupon code', 'error');
                return;
            }

            const cartItems = @json($cartItems);
            const productIds = cartItems.map(item => item.product.id);
            const cartTotal = {{ $subtotal }};
            const customerEmail = document.querySelector('input[name="customer_email"]')?.value || '';

            const btn = document.getElementById('apply-coupon-btn');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Applying...';
            }

            fetch('{{ route("api.ecommerce.coupons.validate") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    code: couponCode.toUpperCase(),
                    cart_total: cartTotal,
                    product_ids: productIds,
                    customer_email: customerEmail
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.valid) {
                    // Store coupon in session and reload page
                    fetch('{{ route("checkout.apply-coupon") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({ code: couponCode.toUpperCase() })
                    })
                    .then(() => {
                        window.location.reload();
                    });
                } else {
                    showCouponMessage(data.message || 'Invalid coupon code', 'error');
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = 'Apply';
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCouponMessage('Failed to apply coupon. Please try again.', 'error');
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Apply';
                }
            });
        }

        function removeCoupon() {
            fetch('{{ route("checkout.remove-coupon") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(() => {
                window.location.reload();
            });
        }

        function showCouponMessage(message, type) {
            const msgDiv = document.getElementById('coupon-message');
            if (msgDiv) {
                msgDiv.textContent = message;
                msgDiv.className = `mt-2 text-sm ${type === 'error' ? 'text-red-600' : 'text-green-600'}`;
                msgDiv.classList.remove('hidden');
                setTimeout(() => {
                    msgDiv.classList.add('hidden');
                }, 5000);
            }
        }

        function uploadPrescription(event) {
            const file = event.target.files[0];
            if (!file) return;

            const formData = new FormData();
            formData.append('image', file);
            formData.append('customer_name', document.querySelector('input[name="customer_name"]').value || 'Customer');
            formData.append('customer_email', document.querySelector('input[name="customer_email"]').value || 'customer@example.com');
            formData.append('customer_phone', document.querySelector('input[name="customer_phone"]').value || '0000000000');

            fetch('{{ route("checkout.prescription.upload") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const alpineData = Alpine.$data(document.querySelector('[x-data]'));
                    alpineData.prescriptionUploaded = true;
                    alpineData.prescriptionId = data.prescription_id;
                    document.querySelector('input[name="prescription_id"]').value = data.prescription_id;
                }
            })
            .catch(error => {
                console.error('Error uploading prescription:', error);
                alert('Failed to upload prescription. Please try again.');
            });
        }
    </script>

    <!-- Footer -->
    @include('ecommerce::storefront.partials.footer')
    
    {{-- WhatsApp Floating Button --}}
    @include('ecommerce::storefront.partials.whatsapp-button')
</body>
</html>

