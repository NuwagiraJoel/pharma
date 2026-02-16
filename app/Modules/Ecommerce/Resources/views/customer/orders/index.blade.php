@php
use Illuminate\Support\Str;
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>My Orders - {{ \App\Models\Setting::get('company_name', 'Pharmacy Care') }}</title>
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
                <a href="{{ route('customer.dashboard') }}" class="flex items-center space-x-2">
                    <i class="fas fa-arrow-left text-gray-600"></i>
                    <span class="text-gray-600">Back to Dashboard</span>
                </a>
                <a href="{{ route('home') }}" class="text-gray-600 hover:text-primary-brand">
                    <i class="fas fa-home mr-2"></i>Store
                </a>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-8">My Orders</h1>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('customer.orders.index') }}" class="flex gap-4">
                <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-brand">
                    <option value="">All Orders</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="processing" {{ request('status') == 'processing' ? 'selected' : '' }}>Processing</option>
                    <option value="shipped" {{ request('status') == 'shipped' ? 'selected' : '' }}>Shipped</option>
                    <option value="delivered" {{ request('status') == 'delivered' ? 'selected' : '' }}>Delivered</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
                <button type="submit" class="px-6 py-2 bg-primary-brand text-white rounded-lg hover:bg-primary-brand/90 font-semibold">
                    Filter
                </button>
                <a href="{{ route('customer.orders.index') }}" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-semibold">
                    Clear
                </a>
            </form>
        </div>

        <!-- Orders List -->
        @if($orders->count() > 0)
        <div class="space-y-4">
            @foreach($orders as $order)
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <div class="flex items-center space-x-3 mb-2">
                            <h3 class="text-lg font-bold text-gray-900">Order #{{ $order->order_number }}</h3>
                            <span class="px-3 py-1 text-xs font-semibold rounded-full 
                                @if($order->order_status == 'pending') bg-yellow-100 text-yellow-800
                                @elseif($order->order_status == 'processing') bg-blue-100 text-blue-800
                                @elseif($order->order_status == 'shipped') bg-purple-100 text-purple-800
                                @elseif($order->order_status == 'delivered') bg-green-100 text-green-800
                                @else bg-gray-100 text-gray-800
                                @endif">
                                {{ ucfirst($order->order_status) }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-600">
                            <i class="fas fa-calendar mr-2"></i>
                            Placed on {{ $order->created_at->format('M d, Y h:i A') }}
                        </p>
                        <p class="text-sm text-gray-600 mt-1">
                            <i class="fas fa-box mr-2"></i>
                            {{ $order->items->count() }} item(s)
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-2xl font-bold text-primary-brand">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</p>
                        <a href="{{ route('customer.orders.show', $order) }}" 
                            class="text-sm text-primary-brand hover:underline mt-2 inline-block">
                            View Details <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>

                <!-- Order Items Preview -->
                <div class="border-t border-gray-200 pt-4 mt-4">
                    <div class="flex space-x-4 overflow-x-auto">
                        @foreach($order->items->take(3) as $item)
                        <div class="flex-shrink-0">
                            <div class="w-16 h-16 bg-gray-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-pills text-gray-400 text-xl"></i>
                            </div>
                            <p class="text-xs text-gray-600 mt-1 text-center">{{ Str::limit($item->product_name, 15) }}</p>
                        </div>
                        @endforeach
                        @if($order->items->count() > 3)
                        <div class="flex-shrink-0 flex items-center">
                            <span class="text-gray-400">+{{ $order->items->count() - 3 }} more</span>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="mt-6">
            {{ $orders->links() }}
        </div>
        @else
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <i class="fas fa-shopping-bag text-6xl text-gray-300 mb-4"></i>
            <p class="text-xl text-gray-600 mb-4">No orders found</p>
            <a href="{{ route('home') }}" 
                class="inline-block bg-primary-brand text-white px-8 py-3 rounded-lg hover:bg-primary-brand/90 font-semibold">
                Start Shopping
            </a>
        </div>
        @endif
    </div>
</body>
</html>

