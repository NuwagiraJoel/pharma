<x-app-layout>
    <x-slot name="header">
        {{ __('Payment Settings') }}
    </x-slot>

    <div class="space-y-6">
        <form method="POST" action="{{ route('admin.ecommerce.payment-settings.update') }}" class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            @csrf
            @method('PUT')

            <div class="space-y-6">
                @foreach($gateways as $gateway)
                <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $gateway->display_name }}</h3>
                        <label class="flex items-center">
                            <input type="checkbox" name="gateways[{{ $gateway->gateway }}][is_enabled]" value="1" {{ $gateway->is_enabled ? 'checked' : '' }} class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 dark:text-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-600">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Enable</span>
                        </label>
                    </div>

                    <input type="hidden" name="gateways[{{ $gateway->gateway }}][gateway]" value="{{ $gateway->gateway }}">
                    <input type="hidden" name="gateways[{{ $gateway->gateway }}][display_name]" value="{{ $gateway->display_name }}">

                    @if($gateway->is_test_mode)
                    <div class="mb-4 p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
                        <p class="text-xs font-semibold text-blue-800 dark:text-blue-200 mb-2">Test Mode Credentials:</p>
                        @if($gateway->gateway === 'ssl_commerz')
                        <p class="text-xs text-blue-700 dark:text-blue-300">Store ID: testbox | Store Password: qwerty</p>
                        @elseif($gateway->gateway === 'razorpay')
                        <p class="text-xs text-blue-700 dark:text-blue-300">API Key: rzp_test_... | API Secret: (Get from Razorpay Dashboard)</p>
                        @elseif($gateway->gateway === 'paystack')
                        <p class="text-xs text-blue-700 dark:text-blue-300">API Key: pk_test_... | API Secret: sk_test_... (Get from Paystack Dashboard)</p>
                        @elseif($gateway->gateway === 'stripe')
                        <p class="text-xs text-blue-700 dark:text-blue-300">API Key: pk_test_... | API Secret: sk_test_... (Get from Stripe Dashboard)</p>
                        @elseif($gateway->gateway === 'bkash')
                        <p class="text-xs text-blue-700 dark:text-blue-300">App Key: (Get from bKash Merchant Portal) | App Secret: (Get from bKash Merchant Portal) | Username: (Your bKash Username) | Password: (Your bKash Password)</p>
                        @elseif($gateway->gateway === 'paytm')
                        <p class="text-xs text-blue-700 dark:text-blue-300">Merchant ID: (Get from Paytm Dashboard) | Merchant Key: (Get from Paytm Dashboard)</p>
                        @endif
                        <p class="text-xs text-blue-600 dark:text-blue-400 mt-2">Note: Replace with your live credentials when going to production.</p>
                    </div>
                    @endif

                    @php
                        $missingCredentials = false;
                        if($gateway->gateway === 'ssl_commerz' && (empty($gateway->store_id) || empty($gateway->store_password))) {
                            $missingCredentials = true;
                        } elseif(in_array($gateway->gateway, ['razorpay', 'paystack', 'stripe']) && (empty($gateway->api_key) || empty($gateway->api_secret))) {
                            $missingCredentials = true;
                        } elseif($gateway->gateway === 'bkash' && (empty($gateway->api_key) || empty($gateway->api_secret) || empty($gateway->merchant_id) || empty($gateway->store_password))) {
                            $missingCredentials = true;
                        } elseif($gateway->gateway === 'paytm' && (empty($gateway->merchant_id ?? $gateway->store_id) || empty($gateway->api_secret ?? $gateway->store_password))) {
                            $missingCredentials = true;
                        }
                    @endphp

                    @php
                        $systemCurrency = strtoupper(\App\Models\Setting::get('currency', 'USD'));
                        $supportedCurrencies = \App\Modules\Ecommerce\Services\PaymentGatewayService::getSupportedCurrencies($gateway->gateway);
                        $currencyNotSupported = ($gateway->is_enabled && $supportedCurrencies !== null && !in_array($systemCurrency, $supportedCurrencies));
                    @endphp

                    @if($gateway->is_enabled && $missingCredentials)
                    <div class="mb-4 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg">
                        <p class="text-xs font-semibold text-red-800 dark:text-red-200 mb-1">
                            <i class="fas fa-exclamation-triangle mr-1"></i>Warning: Missing Credentials
                        </p>
                        <p class="text-xs text-red-700 dark:text-red-300">This payment gateway is enabled but credentials are missing. Please configure all required fields below.</p>
                    </div>
                    @endif

                    @if($currencyNotSupported)
                    <div class="mb-4 p-3 bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800 rounded-lg">
                        <p class="text-xs font-semibold text-orange-800 dark:text-orange-200 mb-1">
                            <i class="fas fa-exclamation-triangle mr-1"></i>Currency Not Supported
                        </p>
                        <p class="text-xs text-orange-700 dark:text-orange-300 mb-2">
                            {{ $gateway->display_name }} does not support your current system currency (<strong>{{ $systemCurrency }}</strong>).
                        </p>
                        <p class="text-xs text-orange-700 dark:text-orange-300">
                            <strong>Supported currencies:</strong> {{ implode(', ', $supportedCurrencies) }}
                        </p>
                        <p class="text-xs text-orange-600 dark:text-orange-400 mt-2">
                            ⚠️ This gateway will be automatically hidden from checkout if currency is not supported. Change your system currency or disable this gateway.
                        </p>
                    </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @if(in_array($gateway->gateway, ['ssl_commerz']))
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Store ID</label>
                            <input type="text" name="gateways[{{ $gateway->gateway }}][store_id]" value="{{ $gateway->store_id }}" 
                                placeholder="testbox (for testing)" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Test: testbox | Live: Your SSL Commerz Store ID</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Store Password</label>
                            <input type="password" name="gateways[{{ $gateway->gateway }}][store_password]" value="{{ $gateway->store_password }}" 
                                placeholder="qwerty (for testing)" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Test: qwerty | Live: Your SSL Commerz Store Password</p>
                        </div>
                        @endif

                        @if(in_array($gateway->gateway, ['razorpay', 'paystack', 'stripe']))
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">API Key</label>
                            <input type="text" name="gateways[{{ $gateway->gateway }}][api_key]" value="{{ $gateway->api_key }}" 
                                placeholder="@if($gateway->gateway === 'razorpay')rzp_test_...@elseif($gateway->gateway === 'paystack')pk_test_...@elseif($gateway->gateway === 'stripe')pk_test_...@endif" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                @if($gateway->gateway === 'razorpay')
                                Test: rzp_test_... | Live: rzp_live_... (Get from Razorpay Dashboard)
                                @elseif($gateway->gateway === 'paystack')
                                Test: pk_test_... | Live: pk_live_... (Get from Paystack Dashboard)
                                <br><span class="text-red-600 dark:text-red-400 font-semibold">⚠️ Important: Use Public Key (starts with pk_), NOT Secret Key (sk_)</span>
                                @elseif($gateway->gateway === 'stripe')
                                Test: pk_test_... | Live: pk_live_... (Get from Stripe Dashboard)
                                <br><span class="text-red-600 dark:text-red-400 font-semibold">⚠️ Important: Use Publishable Key (starts with pk_), NOT Secret Key (sk_)</span>
                                @endif
                            </p>
                            @if($gateway->gateway === 'paystack' && !empty($gateway->api_key) && !preg_match('/^pk_(test|live)_/', $gateway->api_key))
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 font-semibold">
                                ⚠️ Invalid format! Paystack Public Key must start with "pk_test_" or "pk_live_"
                            </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">API Secret</label>
                            <input type="password" name="gateways[{{ $gateway->gateway }}][api_secret]" value="{{ $gateway->api_secret }}" 
                                placeholder="@if($gateway->gateway === 'razorpay')Test Secret Key@elseif($gateway->gateway === 'paystack')sk_test_...@elseif($gateway->gateway === 'stripe')sk_test_...@endif" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                @if($gateway->gateway === 'razorpay')
                                Test: (Get from Razorpay Dashboard) | Live: (Get from Razorpay Dashboard)
                                @elseif($gateway->gateway === 'paystack')
                                Test: sk_test_... | Live: sk_live_... (Get from Paystack Dashboard)
                                @elseif($gateway->gateway === 'stripe')
                                Test: sk_test_... | Live: sk_live_... (Get from Stripe Dashboard)
                                @endif
                            </p>
                        </div>
                        @endif

                        @if(in_array($gateway->gateway, ['bkash']))
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">API Key (App Key)</label>
                            <input type="text" name="gateways[{{ $gateway->gateway }}][api_key]" value="{{ $gateway->api_key }}" 
                                placeholder="Get from bKash Merchant Portal" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Test: (Get from bKash Sandbox) | Live: (Get from bKash Production Portal)</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">API Secret (App Secret)</label>
                            <input type="password" name="gateways[{{ $gateway->gateway }}][api_secret]" value="{{ $gateway->api_secret }}" 
                                placeholder="Get from bKash Merchant Portal" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Test: (Get from bKash Sandbox) | Live: (Get from bKash Production Portal)</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Username</label>
                            <input type="text" name="gateways[{{ $gateway->gateway }}][merchant_id]" value="{{ $gateway->merchant_id }}" 
                                placeholder="Your bKash Username" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Test: (Sandbox Username) | Live: (Production Username)</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Password</label>
                            <input type="password" name="gateways[{{ $gateway->gateway }}][store_password]" value="{{ $gateway->store_password }}" 
                                placeholder="Your bKash Password" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Test: (Sandbox Password) | Live: (Production Password)</p>
                        </div>
                        @endif

                        @if(in_array($gateway->gateway, ['paytm']))
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Merchant ID</label>
                            <input type="text" name="gateways[{{ $gateway->gateway }}][merchant_id]" value="{{ $gateway->merchant_id ?? $gateway->store_id }}" 
                                placeholder="Get from Paytm Dashboard" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Test: (Get from Paytm Staging Dashboard) | Live: (Get from Paytm Production Dashboard)</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Merchant Key</label>
                            <input type="password" name="gateways[{{ $gateway->gateway }}][api_secret]" value="{{ $gateway->api_secret ?? $gateway->store_password }}" 
                                placeholder="Get from Paytm Dashboard" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Test: (Get from Paytm Staging Dashboard) | Live: (Get from Paytm Production Dashboard)</p>
                        </div>
                        @endif

                        <div>
                            <label class="flex items-center">
                                <input type="checkbox" name="gateways[{{ $gateway->gateway }}][is_test_mode]" value="1" {{ $gateway->is_test_mode ? 'checked' : '' }} class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 dark:text-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-600">
                                <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Test Mode</span>
                            </label>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="mt-6">
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Save Settings</button>
            </div>
        </form>
    </div>
</x-app-layout>

