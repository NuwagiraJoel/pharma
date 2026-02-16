<x-app-layout>
    <x-slot name="header">
        {{ __('Order Details') }} - {{ $order->order_number }}
    </x-slot>

    @php
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol(\App\Models\Setting::get('currency', 'USD'));
    @endphp

    <div class="space-y-6">
        @if(session('success'))
        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-4">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-green-600 dark:text-green-400 mr-2"></i>
                <p class="text-sm text-green-800 dark:text-green-200">{{ session('success') }}</p>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-4">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle text-red-600 dark:text-red-400 mr-2"></i>
                <p class="text-sm text-red-800 dark:text-red-200">{{ session('error') }}</p>
            </div>
        </div>
        @endif

        @if(session('info'))
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
            <div class="flex items-center">
                <i class="fas fa-info-circle text-blue-600 dark:text-blue-400 mr-2"></i>
                <p class="text-sm text-blue-800 dark:text-blue-200">{{ session('info') }}</p>
            </div>
        </div>
        @endif
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold mb-4">Order Items</h3>
                    <div class="space-y-4">
                        @foreach($order->items as $item)
                        <div class="flex justify-between items-center border-b pb-4">
                            <div>
                                <p class="font-medium">{{ $item->product_name }}</p>
                                <p class="text-sm text-gray-500">SKU: {{ $item->product_sku }}</p>
                                <p class="text-sm text-gray-500">Qty: {{ $item->quantity }} × {{ $currencySymbol }}{{ number_format($item->price, 2) }}</p>
                            </div>
                            <p class="font-semibold">{{ $currencySymbol }}{{ number_format($item->subtotal, 2) }}</p>
                        </div>
                        @endforeach
                    </div>
                    <div class="mt-4 pt-4 border-t">
                        <div class="flex justify-between mb-2">
                            <span>Subtotal:</span>
                            <span>{{ $currencySymbol }}{{ number_format($order->subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between mb-2">
                            <span>Shipping:</span>
                            <span>{{ $currencySymbol }}{{ number_format($order->shipping_cost, 2) }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-lg">
                            <span>Total:</span>
                            <span>{{ $currencySymbol }}{{ number_format($order->total, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold mb-4">Order Information</h3>
                    <div class="space-y-2 text-sm">
                        <p><strong>Status:</strong> <span class="px-2 py-1 rounded-full bg-yellow-100 text-yellow-800">{{ ucfirst($order->order_status) }}</span></p>
                        <p><strong>Payment:</strong> 
                            <span class="px-2 py-1 rounded-full {{ $order->payment_status === 'paid' ? 'bg-green-100 text-green-800' : ($order->payment_status === 'failed' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800') }}">
                                {{ ucfirst($order->payment_status) }}
                            </span>
                        </p>
                        <p><strong>Method:</strong> {{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}</p>
                    </div>

                    @if($order->payment_method === 'paystack' && $order->payment_status !== 'paid')
                    <div class="mt-4 p-3 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
                        <p class="text-sm text-yellow-800 dark:text-yellow-200 mb-2">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            Payment status is pending. If payment was completed, verify it with Paystack.
                        </p>
                        <form method="POST" action="{{ route('admin.ecommerce.orders.verify-payment', $order) }}" class="inline">
                            @csrf
                            <button type="submit" class="px-4 py-2 bg-yellow-600 text-white rounded-md hover:bg-yellow-700 text-sm font-medium">
                                <i class="fas fa-check-circle mr-2"></i>Verify Payment with Paystack
                            </button>
                        </form>
                    </div>
                    @endif

                    <div class="mt-4 space-y-2">
                        <a href="{{ route('admin.ecommerce.orders.invoice.show', $order) }}" 
                            class="block w-full text-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            <i class="fas fa-file-invoice mr-2"></i>View Invoice
                        </a>
                        <a href="{{ route('admin.ecommerce.orders.invoice.pdf', $order) }}" 
                            class="block w-full text-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                            <i class="fas fa-file-pdf mr-2"></i>Download PDF
                        </a>
                    </div>

                    <form method="POST" action="{{ route('admin.ecommerce.orders.update-status', $order) }}" class="mt-4">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-sm font-medium mb-2">Update Status</label>
                            <select name="order_status" class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                <option value="pending" {{ $order->order_status === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="confirmed" {{ $order->order_status === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                <option value="processing" {{ $order->order_status === 'processing' ? 'selected' : '' }}>Processing</option>
                                <option value="shipped" {{ $order->order_status === 'shipped' ? 'selected' : '' }}>Shipped</option>
                                <option value="delivered" {{ $order->order_status === 'delivered' ? 'selected' : '' }}>Delivered</option>
                                <option value="cancelled" {{ $order->order_status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium mb-2">Payment Status <span class="text-xs text-gray-500">(Manual Override)</span></label>
                            <select name="payment_status" class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                <option value="">-- Keep Current ({{ ucfirst($order->payment_status) }}) --</option>
                                <option value="pending" {{ $order->payment_status === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="paid" {{ $order->payment_status === 'paid' ? 'selected' : '' }}>Paid</option>
                                <option value="failed" {{ $order->payment_status === 'failed' ? 'selected' : '' }}>Failed</option>
                                <option value="refunded" {{ $order->payment_status === 'refunded' ? 'selected' : '' }}>Refunded</option>
                                <option value="cancelled" {{ $order->payment_status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Use "Verify Payment" button above for automatic verification, or select here for manual update.</p>
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium mb-2">Tracking Number</label>
                            <input type="text" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number ?? '') }}" 
                                placeholder="Enter tracking number (optional)"
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 mt-1">Required when status is "Shipped"</p>
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium mb-2">Notes</label>
                            <textarea name="notes" rows="3" class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">{{ $order->notes }}</textarea>
                        </div>
                        <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Update</button>
                    </form>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold mb-4">Shipping Address</h3>
                    <div class="text-sm space-y-1">
                        <p>{{ $order->customer_name }}</p>
                        <p>{{ $order->shipping_address }}</p>
                        <p>{{ $order->shipping_city }}, {{ $order->shipping_state }} {{ $order->shipping_postal_code }}</p>
                        <p>{{ $order->shipping_country }}</p>
                        <p class="mt-2"><strong>Phone:</strong> {{ $order->customer_phone }}</p>
                        <p><strong>Email:</strong> {{ $order->customer_email }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
