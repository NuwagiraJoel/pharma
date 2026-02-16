<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Order #{{ $order->order_number }} - {{ \App\Models\Setting::get('company_name', 'Pharmacy Care') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @vite(['resources/css/vendor/fontawesome.css'])
    @php
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    @endphp
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <a href="{{ route('customer.orders.index') }}" class="flex items-center space-x-2">
                    <i class="fas fa-arrow-left text-gray-600"></i>
                    <span class="text-gray-600">Back to Orders</span>
                </a>
                <a href="{{ route('home') }}" class="text-gray-600 hover:text-primary-brand">
                    <i class="fas fa-home mr-2"></i>Store
                </a>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Order #{{ $order->order_number }}</h1>
            <p class="text-gray-600 mt-2">Placed on {{ $order->created_at->format('F d, Y \a\t h:i A') }}</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Order Details -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Order Status -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-xl font-bold text-gray-900">Order Status</h2>
                        <span class="px-4 py-2 text-sm font-semibold rounded-full 
                            @if($order->order_status == 'pending') bg-yellow-100 text-yellow-800
                            @elseif($order->order_status == 'processing') bg-blue-100 text-blue-800
                            @elseif($order->order_status == 'shipped') bg-purple-100 text-purple-800
                            @elseif($order->order_status == 'delivered') bg-green-100 text-green-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ ucfirst($order->order_status) }}
                        </span>
                    </div>
                    <div class="space-y-2 text-sm text-gray-600">
                        <p><strong>Payment Status:</strong> <span class="capitalize">{{ $order->payment_status }}</span></p>
                        <p><strong>Payment Method:</strong> <span class="capitalize">{{ str_replace('_', ' ', $order->payment_method) }}</span></p>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Order Items</h2>
                    <div class="space-y-4">
                        @foreach($order->items as $item)
                        <div class="flex justify-between items-start border-b pb-4 last:border-0">
                            <div class="flex-1">
                                <h3 class="font-semibold text-gray-900">{{ $item->product_name }}</h3>
                                <p class="text-sm text-gray-600 mt-1">SKU: {{ $item->product_sku }}</p>
                                <p class="text-sm text-gray-600">Quantity: {{ $item->quantity }} × {{ $currencySymbol }}{{ number_format($item->price, 2) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-gray-900">{{ $currencySymbol }}{{ number_format($item->subtotal, 2) }}</p>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <!-- Shipping Address -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Shipping Address</h2>
                    <div class="text-gray-600">
                        <p class="font-semibold text-gray-900">{{ $order->customer_name }}</p>
                        <p>{{ $order->shipping_address }}</p>
                        <p>{{ $order->shipping_city }}, {{ $order->shipping_state }} {{ $order->shipping_postal_code }}</p>
                        <p>{{ $order->shipping_country }}</p>
                        <p class="mt-2"><i class="fas fa-phone mr-2"></i>{{ $order->customer_phone }}</p>
                        <p><i class="fas fa-envelope mr-2"></i>{{ $order->customer_email }}</p>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow p-6 sticky top-4">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Order Summary</h2>
                    <div class="space-y-3">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Subtotal</span>
                            <span class="text-gray-900">{{ $currencySymbol }}{{ number_format($order->subtotal, 2) }}</span>
                        </div>
                        @if($order->shipping_cost > 0)
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Shipping</span>
                            <span class="text-gray-900">{{ $currencySymbol }}{{ number_format($order->shipping_cost, 2) }}</span>
                        </div>
                        @endif
                        @if($order->vat_amount > 0)
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">VAT</span>
                            <span class="text-gray-900">{{ $currencySymbol }}{{ number_format($order->vat_amount, 2) }}</span>
                        </div>
                        @endif
                        @if($order->tax_amount > 0)
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">TAX/GST</span>
                            <span class="text-gray-900">{{ $currencySymbol }}{{ number_format($order->tax_amount, 2) }}</span>
                        </div>
                        @endif
                        @if($order->discount_amount > 0)
                        <div class="flex justify-between text-sm text-green-600">
                            <span>Discount</span>
                            <span>-{{ $currencySymbol }}{{ number_format($order->discount_amount, 2) }}</span>
                        </div>
                        @endif
                        <div class="border-t border-gray-200 pt-3 mt-3">
                            <div class="flex justify-between">
                                <span class="font-bold text-gray-900">Total</span>
                                <span class="font-bold text-primary-brand text-xl">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-6 border-t border-gray-200">
                        @if(in_array($order->order_status, ['pending', 'processing']))
                        <!-- Cancel Order Button -->
                        <button onclick="showCancelModal()" 
                            class="block w-full text-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold mb-3">
                            <i class="fas fa-times-circle mr-2"></i>Cancel Order
                        </button>
                        @endif

                        <a href="{{ route('customer.orders.invoice.show', $order) }}" 
                            class="block w-full text-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold">
                            <i class="fas fa-file-invoice mr-2"></i>View Invoice
                        </a>
                        <a href="{{ route('customer.orders.invoice.pdf', $order) }}" 
                            class="block w-full text-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold mt-3">
                            <i class="fas fa-file-pdf mr-2"></i>Download PDF Invoice
                        </a>
                        <a href="{{ route('customer.orders.index') }}" 
                            class="block w-full text-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 font-semibold mt-3">
                            Back to Orders
                        </a>
                        <a href="{{ route('home') }}" 
                            class="block w-full text-center px-4 py-2 bg-primary-brand text-white rounded-lg hover:bg-primary-brand/90 font-semibold mt-3">
                            Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cancel Order Modal -->
    <div id="cancelModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50" style="display: none;">
        <div class="bg-white rounded-lg shadow-xl p-6 max-w-md w-full mx-4">
            <h3 class="text-xl font-bold text-gray-900 mb-4">Cancel Order</h3>
            <p class="text-gray-600 mb-4">Are you sure you want to cancel order #{{ $order->order_number }}? This action cannot be undone.</p>
            
            <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" id="cancelForm">
                @csrf
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Reason for Cancellation (Optional)</label>
                    <textarea name="cancellation_reason" rows="3" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-brand focus:border-transparent"
                        placeholder="Please let us know why you're cancelling this order..."></textarea>
                </div>
                
                <div class="flex gap-3">
                    <button type="submit" 
                        class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold">
                        Yes, Cancel Order
                    </button>
                    <button type="button" onclick="hideCancelModal()" 
                        class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-semibold">
                        No, Keep Order
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showCancelModal() {
            document.getElementById('cancelModal').style.display = 'flex';
        }

        function hideCancelModal() {
            document.getElementById('cancelModal').style.display = 'none';
        }

        // Close modal when clicking outside
        document.getElementById('cancelModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideCancelModal();
            }
        });
    </script>
</body>
</html>

