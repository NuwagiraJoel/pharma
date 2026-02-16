<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>My Account - {{ \App\Models\Setting::get('company_name', 'Pharmacy Care') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/vendor/fontawesome.css'])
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
                <a href="{{ route('home') }}" class="flex items-center space-x-2">
                    <div class="w-10 h-10 bg-pharmacy-yellow rounded-lg flex items-center justify-center">
                        <i class="fas fa-heartbeat text-gray-900"></i>
                    </div>
                    <span class="text-xl font-bold text-gray-900">{{ \App\Models\Setting::get('company_name', 'Pharmacy Care') }}</span>
                </a>
                <div class="flex items-center gap-4">
                    <a href="{{ route('home') }}" class="text-gray-600 hover:text-primary-brand">
                        <i class="fas fa-home mr-2"></i>Back to Store
                    </a>
                    <form method="POST" action="{{ route('customer.logout') }}">
                        @csrf
                        <button type="submit" class="text-gray-600 hover:text-primary-brand">
                            <i class="fas fa-sign-out-alt mr-2"></i>Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">My Account</h1>
            <p class="text-gray-600 mt-2">Welcome back, {{ auth()->user()->name }}!</p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Orders</p>
                        <p class="text-2xl font-bold text-gray-900">{{ $totalOrders }}</p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-shopping-bag text-blue-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Pending Orders</p>
                        <p class="text-2xl font-bold text-yellow-600">{{ $pendingOrders }}</p>
                    </div>
                    <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clock text-yellow-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Completed Orders</p>
                        <p class="text-2xl font-bold text-green-600">{{ $completedOrders }}</p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Spent</p>
                        <p class="text-2xl font-bold text-primary-brand">{{ $currencySymbol }}{{ number_format($totalSpent, 2) }}</p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-dollar-sign text-purple-600 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Quick Actions -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Quick Actions</h2>
                    <div class="space-y-3">
                        <a href="{{ route('customer.profile.edit') }}" 
                            class="flex items-center space-x-3 p-3 rounded-lg hover:bg-gray-50 transition">
                            <i class="fas fa-user text-primary-brand"></i>
                            <span>Edit Profile</span>
                        </a>
                        <a href="{{ route('customer.orders.index') }}" 
                            class="flex items-center space-x-3 p-3 rounded-lg hover:bg-gray-50 transition">
                            <i class="fas fa-shopping-bag text-primary-brand"></i>
                            <span>My Orders</span>
                        </a>
                        <a href="{{ route('home') }}" 
                            class="flex items-center space-x-3 p-3 rounded-lg hover:bg-gray-50 transition">
                            <i class="fas fa-store text-primary-brand"></i>
                            <span>Continue Shopping</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6 border-b border-gray-200">
                        <div class="flex justify-between items-center">
                            <h2 class="text-xl font-bold text-gray-900">Recent Orders</h2>
                            <a href="{{ route('customer.orders.index') }}" class="text-primary-brand hover:underline text-sm">
                                View All
                            </a>
                        </div>
                    </div>

                    @if($recentOrders->count() > 0)
                    <div class="divide-y divide-gray-200">
                        @foreach($recentOrders as $order)
                        <div class="p-6 hover:bg-gray-50 transition">
                            <div class="flex justify-between items-start">
                                <div>
                                    <div class="flex items-center space-x-3 mb-2">
                                        <h3 class="font-semibold text-gray-900">Order #{{ $order->order_number }}</h3>
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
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
                                        {{ $order->created_at->format('M d, Y') }}
                                    </p>
                                    <p class="text-sm text-gray-600 mt-1">
                                        <i class="fas fa-box mr-2"></i>
                                        {{ $order->items->count() }} item(s)
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-lg font-bold text-primary-brand">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</p>
                                    <a href="{{ route('customer.orders.show', $order) }}" 
                                        class="text-sm text-primary-brand hover:underline mt-2 inline-block">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="p-12 text-center">
                        <i class="fas fa-shopping-bag text-6xl text-gray-300 mb-4"></i>
                        <p class="text-gray-600 mb-4">You haven't placed any orders yet.</p>
                        <a href="{{ route('home') }}" 
                            class="inline-block bg-primary-brand text-white px-6 py-3 rounded-lg hover:bg-primary-brand/90 font-semibold">
                            Start Shopping
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</body>
</html>

