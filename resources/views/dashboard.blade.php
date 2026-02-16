<x-app-layout>
    <x-slot name="header">
        @php
        $currentStore = null;
        if (session('store_context') === 'store' && session('current_store_id') && \App\Support\MultiStoreHelper::available()) {
            $currentStore = \Modules\MultiStore\Models\Store::find(session('current_store_id'));
        }
        @endphp
        
        @if($currentStore)
        <div>
            <h2 class="font-semibold text-2xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ $currentStore->name }} - Dashboard
            </h2>
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                Store Code: {{ $currentStore->code }}
            </p>
        </div>
        @else
        <h2 class="font-semibold text-2xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Pharmacy Dashboard') }}
        </h2>
        @endif
    </x-slot>

    <div class="py-6 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Store Balance Cards (Only show if user can view financial data) -->
            @if($canViewFinancial ?? false)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6">
                <!-- Store Cash -->
                <div class="bg-gradient-to-br from-green-50 to-emerald-50 dark:from-gray-800 dark:to-gray-800 rounded-lg shadow-md border-l-4 border-green-500 p-4 sm:p-6 hover:shadow-lg transition-shadow">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300">Store Cash</h3>
                        <div class="w-10 h-10 rounded-lg bg-green-500 flex items-center justify-center shadow-sm">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z">
                                </path>
                            </svg>
                        </div>
                    </div>
                    <div class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">{{ $currencySymbol }}{{
                        number_format(is_object($cashStore) ? $cashStore->store_cash : ($cashStore['store_cash'] ?? 0), 2) }}</div>
                </div>

                <!-- Bank Balance -->
                <div class="bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-gray-800 dark:to-gray-800 rounded-lg shadow-md border-l-4 border-blue-500 p-4 sm:p-6 hover:shadow-lg transition-shadow">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300">Bank Balance</h3>
                        <div class="w-10 h-10 rounded-lg bg-blue-500 flex items-center justify-center shadow-sm">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z">
                                </path>
                            </svg>
                        </div>
                    </div>
                    <div class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">{{ $currencySymbol }}{{
                        number_format(is_object($cashStore) ? $cashStore->bank_balance : ($cashStore['bank_balance'] ?? 0), 2) }}</div>
                </div>

                <!-- MFS Balance -->
                <div class="bg-gradient-to-br from-purple-50 to-pink-50 dark:from-gray-800 dark:to-gray-800 rounded-lg shadow-md border-l-4 border-purple-500 p-4 sm:p-6 hover:shadow-lg transition-shadow">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300">MFS Balance</h3>
                        <div class="w-10 h-10 rounded-lg bg-purple-500 flex items-center justify-center shadow-sm">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">{{ $currencySymbol }}{{
                        number_format(is_object($cashStore) ? $cashStore->mfs_balance : ($cashStore['mfs_balance'] ?? 0), 2) }}</div>
                </div>

                <!-- Total Balance -->
                <div class="bg-gradient-to-br from-indigo-600 to-purple-700 dark:from-indigo-700 dark:to-purple-800 rounded-lg shadow-lg border-l-4 border-indigo-400 p-4 sm:p-6 hover:shadow-xl transition-shadow">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-semibold text-white">Total Balance</h3>
                        <div class="w-10 h-10 rounded-lg bg-white/20 backdrop-blur-sm flex items-center justify-center shadow-sm">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z">
                                </path>
                            </svg>
                        </div>
                    </div>
                    <div class="text-xl sm:text-2xl font-bold text-white">{{ $currencySymbol }}{{
                        number_format($cashStore->total_balance ?? 0, 2) }}</div>
                </div>
            </div>
            @endif

            <!-- Top Row -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 mb-6">
                <!-- Medicine Info Card (Dark) - Only show if user can view inventory/products -->
                @if($canViewInventory ?? false || $canViewProducts ?? false)
                <div class="bg-gradient-to-br from-gray-800 to-gray-900 dark:from-gray-900 dark:to-gray-950 rounded-lg p-4 sm:p-6 text-white shadow-lg border border-gray-700">
                    <h3 class="text-base sm:text-lg font-semibold mb-3 sm:mb-4">{{ __('Medicine Info') }}</h3>
                    <div class="flex items-center justify-between flex-wrap gap-3 sm:gap-4">
                        <!-- Available (Green) -->
                        <div class="flex flex-col items-center flex-1 min-w-[80px]">
                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-gradient-to-br from-green-500 to-emerald-600 flex items-center justify-center mb-2 shadow-lg">
                                <svg class="w-6 h-6 sm:w-8 sm:h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </div>
                            <span class="text-sm sm:text-base font-semibold text-white">{{ number_format($availableStock) }}</span>
                            <span class="text-xs text-gray-300 mt-1">{{ __('Available') }}</span>
                        </div>
                        <!-- Low Stock (Yellow) -->
                        <div class="flex flex-col items-center flex-1 min-w-[80px]">
                            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-gradient-to-br from-yellow-400 to-orange-500 flex items-center justify-center mb-2 shadow-lg">
                                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                </svg>
                            </div>
                            <span class="text-sm sm:text-base font-semibold text-white">{{ $lowStockCount }}</span>
                            <span class="text-xs text-gray-300 mt-1">{{ __('Low Stock') }}</span>
                        </div>
                        <!-- Out of Stock (Red) -->
                        <div class="flex flex-col items-center flex-1 min-w-[80px]">
                            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-gradient-to-br from-red-500 to-rose-600 flex items-center justify-center mb-2 shadow-lg">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </div>
                            <span class="text-sm sm:text-base font-semibold text-white">{{ $outOfStockCount }}</span>
                            <span class="text-xs text-gray-300 mt-1">{{ __('Out of Stock') }}</span>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Profit and Loss - Only show if user can view financial/reports -->
                @if($canViewFinancial ?? false || $canViewReports ?? false)
                <div
                    class="bg-gradient-to-br {{ $profitLossToday['net_profit'] >= 0 ? 'from-emerald-50 to-green-50' : 'from-red-50 to-rose-50' }} dark:{{ $profitLossToday['net_profit'] >= 0 ? 'from-emerald-900/20 to-green-900/20' : 'from-red-900/20 to-rose-900/20' }} rounded-lg p-4 sm:p-6 shadow-lg border-2 {{ $profitLossToday['net_profit'] >= 0 ? 'border-green-300 dark:border-green-700' : 'border-red-300 dark:border-red-700' }}">
                    <div class="flex justify-between items-center mb-3 sm:mb-4 flex-wrap gap-2">
                        <h3
                            class="text-base sm:text-lg font-semibold {{ $profitLossToday['net_profit'] >= 0 ? 'text-green-800 dark:text-green-300' : 'text-red-800 dark:text-red-300' }}">
                            {{ __('Total Profit and Loss') }}</h3>
                        <a href="{{ route('admin.profit-loss.index') }}"
                            class="text-blue-600 dark:text-blue-400 hover:underline text-xs sm:text-sm font-medium">
                            {{ __('View Details') }}
                        </a>
                    </div>
                    <div class="space-y-3">
                        <!-- Period Selector -->
                        <div class="flex gap-1 sm:gap-2 mb-3 flex-wrap">
                            <button onclick="loadProfitLoss('today')" id="plToday"
                                class="px-2 sm:px-3 py-1 bg-yellow-400 hover:bg-yellow-500 text-gray-900 rounded text-xs font-semibold shadow-sm transition">{{ __('Today') }}</button>
                            <button onclick="loadProfitLoss('yesterday')" id="plYesterday"
                                class="px-2 sm:px-3 py-1 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs transition">{{ __('Yesterday') }}</button>
                            <button onclick="loadProfitLoss('week')" id="plWeek"
                                class="px-2 sm:px-3 py-1 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs transition">{{ __('Week') }}</button>
                            <button onclick="loadProfitLoss('month')" id="plMonth"
                                class="px-2 sm:px-3 py-1 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs transition">{{ __('Month') }}</button>
                        </div>
                        <!-- Profit/Loss Display -->
                        <div id="profitLossContent">
                            <div class="text-center">
                                <div
                                    class="text-2xl sm:text-3xl font-bold {{ $profitLossToday['net_profit'] >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                                    {{ $currencySymbol }}{{ number_format($profitLossToday['net_profit'], 2) }}
                                </div>
                                <div
                                    class="text-xs {{ $profitLossToday['net_profit'] >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }} mt-1 font-medium">
                                    {{ __('Net Profit (Today)') }}</div>
                                <div class="grid grid-cols-2 gap-2 sm:gap-3 mt-3 sm:mt-4 text-xs">
                                    <div class="bg-white dark:bg-gray-800 rounded p-2 shadow-sm">
                                        <div class="text-gray-600 dark:text-gray-400 mb-1">{{ __('Revenue') }}</div>
                                        <div class="font-bold text-gray-900 dark:text-white">{{ $currencySymbol }}{{
                                            number_format($profitLossToday['total_revenue'], 2) }}</div>
                                    </div>
                                    <div class="bg-white dark:bg-gray-800 rounded p-2 shadow-sm">
                                        <div class="text-gray-600 dark:text-gray-400 mb-1">{{ __('Cost') }}</div>
                                        <div class="font-bold text-red-600 dark:text-red-400">{{ $currencySymbol }}{{
                                            number_format($profitLossToday['total_cost'], 2) }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Recent Orders - Only show if user can view sales -->
                @if($canViewSales ?? false)
                <div
                    class="bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 rounded-lg p-4 sm:p-6 shadow-lg border-2 border-blue-300 dark:border-blue-700">
                    <div class="flex justify-between items-center mb-3 sm:mb-4 flex-wrap gap-2">
                        <h3 class="text-base sm:text-lg font-semibold text-blue-800 dark:text-blue-300">{{ __('Recent Orders') }}</h3>
                        <a href="{{ route('admin.reports.sales') }}"
                            class="text-xs sm:text-sm text-blue-600 dark:text-blue-400 hover:underline font-medium">{{ __('See All') }}</a>
                    </div>
                    <div class="flex gap-1 sm:gap-2 mb-3 sm:mb-4 flex-wrap">
                        <button onclick="filterRecentOrders('all')" id="filter-all"
                            class="px-2 sm:px-3 py-1 bg-yellow-400 hover:bg-yellow-500 text-gray-900 rounded text-xs sm:text-sm font-semibold shadow-sm transition">{{ __('ALL') }}</button>
                        <button onclick="filterRecentOrders('sales')" id="filter-sales"
                            class="px-2 sm:px-3 py-1 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs sm:text-sm transition shadow-sm">{{ __('Sales') }}</button>
                        <button onclick="filterRecentOrders('purchase')" id="filter-purchase"
                            class="px-2 sm:px-3 py-1 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs sm:text-sm transition shadow-sm">{{ __('Purchase') }}</button>
                        <button onclick="filterRecentOrders('return')" id="filter-return"
                            class="px-2 sm:px-3 py-1 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs sm:text-sm transition shadow-sm">{{ __('Return') }}</button>
                    </div>
                    <div class="space-y-2 sm:space-y-3 max-h-48 overflow-y-auto" id="recent-orders-container">
                        <!-- All Orders -->
                        <div id="orders-all">
                            @forelse($recentSales as $sale)
                            <div class="flex justify-between items-center text-sm">
                                <div>
                                    <div class="font-medium text-gray-800">Invoice #{{ $sale->invoice_no }}</div>
                                    <div class="text-gray-500 text-xs">{{ $sale->created_at->format('M d, Y') }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="font-semibold text-gray-800">{{ $currencySymbol }}{{ number_format($sale->grand_total, 2) }}
                                    </div>
                                    <a href="{{ route('admin.pos.invoice.show', $sale) }}" class="text-xs text-blue-600 hover:underline">Sale Now</a>
                                </div>
                            </div>
                            @empty
                            <p class="text-sm text-gray-500">{{ __('No recent orders') }}</p>
                            @endforelse
                        </div>
                        <!-- Sales Only -->
                        <div id="orders-sales" class="hidden">
                            @forelse($recentSales as $sale)
                            <div class="flex justify-between items-center text-sm">
                                <div>
                                    <div class="font-medium text-gray-800">Invoice #{{ $sale->invoice_no }}</div>
                                    <div class="text-gray-500 text-xs">{{ $sale->created_at->format('M d, Y') }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="font-semibold text-gray-800">{{ $currencySymbol }}{{ number_format($sale->grand_total, 2) }}
                                    </div>
                                    <a href="{{ route('admin.pos.invoice.show', $sale) }}" class="text-xs text-blue-600 hover:underline">{{ __('Sale Now') }}</a>
                                </div>
                            </div>
                            @empty
                            <p class="text-sm text-gray-500">{{ __('No recent sales') }}</p>
                            @endforelse
                        </div>
                        <!-- Purchases Only -->
                        <div id="orders-purchase" class="hidden">
                            @forelse($recentPurchases as $purchase)
                            <div class="flex justify-between items-center text-sm">
                                <div>
                                    <div class="font-medium text-gray-800">Invoice #{{ $purchase->invoice_no ?? 'N/A' }}</div>
                                    <div class="text-gray-500 text-xs">{{ $purchase->purchase_date->format('M d, Y') }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="font-semibold text-gray-800">{{ $currencySymbol }}{{ number_format($purchase->grand_total, 2) }}
                                    </div>
                                    <a href="{{ route('admin.purchase.show', $purchase) }}" class="text-xs text-blue-600 hover:underline">{{ __('View') }}</a>
                                </div>
                            </div>
                            @empty
                            <p class="text-sm text-gray-500">{{ __('No recent purchases') }}</p>
                            @endforelse
                        </div>
                        <!-- Returns Only -->
                        <div id="orders-return" class="hidden">
                            @forelse($recentReturns as $return)
                            <div class="flex justify-between items-center text-sm">
                                <div>
                                    <div class="font-medium text-gray-800">Invoice #{{ $return->invoice_no }}</div>
                                    <div class="text-gray-500 text-xs">{{ $return->refunded_at?->format('M d, Y') ?? $return->created_at->format('M d, Y') }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="font-semibold text-red-600">{{ $currencySymbol }}{{ number_format($return->grand_total, 2) }}
                                    </div>
                                    <a href="{{ route('admin.pos.invoice.show', $return) }}" class="text-xs text-blue-600 hover:underline">{{ __('View') }}</a>
                                </div>
                            </div>
                            @empty
                            <p class="text-sm text-gray-500">{{ __('No recent returns') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- Middle Row -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 mb-6">
                <!-- Stock Alert - Only show if user can view inventory/products -->
                @if($canViewInventory ?? false || $canViewProducts ?? false)
                <div
                    class="bg-gradient-to-br from-amber-50 to-orange-50 dark:from-amber-900/20 dark:to-orange-900/20 rounded-lg p-4 sm:p-6 shadow-lg border-2 border-amber-300 dark:border-amber-700">
                    <div class="flex justify-between items-center mb-3 sm:mb-4">
                        <h3 class="text-base sm:text-lg font-semibold text-amber-800 dark:text-amber-300">{{ __('Stock Alert') }}</h3>
                        <button class="text-amber-600 dark:text-amber-400 hover:text-amber-700 dark:hover:text-amber-300 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                                </path>
                            </svg>
                        </button>
                    </div>
                    <div class="flex gap-1 sm:gap-2 mb-3 sm:mb-4 flex-wrap">
                        <button
                            class="px-2 sm:px-3 py-1 bg-yellow-400 hover:bg-yellow-500 text-gray-900 rounded text-xs sm:text-sm font-semibold shadow-sm transition">{{ __('ALL') }}</button>
                        <button
                            class="px-2 sm:px-3 py-1 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs sm:text-sm transition shadow-sm">{{ __('LOW STOCK') }}</button>
                        <button
                            class="px-2 sm:px-3 py-1 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs sm:text-sm transition shadow-sm">{{ __('ZERO STOCK') }}</button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs sm:text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th class="text-left py-2 text-gray-600">{{ __('PATIENT') }}</th>
                                    <th class="text-left py-2 text-gray-600">{{ __('BRAND') }}</th>
                                    <th class="text-left py-2 text-gray-600">{{ __('STOCK') }}</th>
                                    <th class="text-left py-2 text-gray-600">{{ __('RACK') }}</th>
                                    <th class="text-left py-2 text-gray-600">{{ __('STATUS') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stockAlerts as $product)
                                <tr class="border-b">
                                    <td class="py-2 text-gray-800">{{ $product->name }}</td>
                                    <td class="py-2 text-gray-600">{{ $product->category->name ?? 'N/A' }}</td>
                                    <td class="py-2">
                                        <span
                                            class="px-2 py-1 rounded text-xs font-semibold {{ $product->stock == 0 ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700' }}">
                                            {{ $product->stock }}
                                        </span>
                                    </td>
                                    <td class="py-2 text-gray-600">-</td>
                                    <td class="py-2">
                                        <span
                                            class="px-2 py-1 rounded text-xs font-semibold bg-yellow-100 text-yellow-700">
                                            {{ $product->stock == 0 ? __('Order Now') : __('Requested') }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="py-4 text-center text-gray-500">{{ __('No stock alerts') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                <!-- Prescriptions - Only show if user can view prescriptions -->
                @if($canViewPrescriptions ?? false)
                <div
                    class="bg-gradient-to-br from-cyan-50 to-teal-50 dark:from-cyan-900/20 dark:to-teal-900/20 rounded-lg p-4 sm:p-6 shadow-lg border-2 border-cyan-300 dark:border-cyan-700">
                    <div class="flex justify-between items-center mb-3 sm:mb-4">
                        <h3 class="text-base sm:text-lg font-semibold text-cyan-800 dark:text-cyan-300">{{ __('Prescriptions') }}</h3>
                        <button class="text-cyan-600 dark:text-cyan-400 hover:text-cyan-700 dark:hover:text-cyan-300 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                                </path>
                            </svg>
                        </button>
                    </div>
                    <div class="space-y-3 sm:space-y-4">
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400 text-sm">{{ __('Patient') }}</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $patientPrescriptions }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400 text-sm">{{ __('Customer') }}</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $customerPrescriptions }}</span>
                        </div>
                        <div class="flex items-center justify-center mt-3 sm:mt-4">
                            <div class="relative w-20 h-20 sm:w-24 sm:h-24">
                                <svg class="transform -rotate-90 w-20 h-20 sm:w-24 sm:h-24">
                                    <circle cx="40" cy="40" r="32" class="sm:hidden" stroke="#e5e7eb" stroke-width="6" fill="none"></circle>
                                    <circle cx="48" cy="48" r="40" class="hidden sm:block" stroke="#e5e7eb" stroke-width="8" fill="none"></circle>
                                    <circle cx="40" cy="40" r="32" class="sm:hidden dark:stroke-gray-700" stroke="#3b82f6" stroke-width="6" fill="none"
                                        stroke-dasharray="{{ ($totalPrescriptions > 0 ? ($totalPrescriptions / 100) * 201 : 0) }} 201"
                                        stroke-dashoffset="0"></circle>
                                    <circle cx="48" cy="48" r="40" class="hidden sm:block" stroke="#3b82f6" stroke-width="8" fill="none"
                                        stroke-dasharray="{{ ($totalPrescriptions > 0 ? ($totalPrescriptions / 100) * 251.2 : 0) }} 251.2"
                                        stroke-dashoffset="0"></circle>
                                </svg>
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <span class="text-xl sm:text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $totalPrescriptions }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Expired - Only show if user can view inventory/products -->
                @if($canViewInventory ?? false || $canViewProducts ?? false)
                <div class="bg-gradient-to-br from-red-600 to-rose-700 dark:from-red-700 dark:to-rose-800 rounded-lg p-4 sm:p-6 shadow-lg text-white border border-red-500">
                    <div class="flex justify-between items-center mb-3 sm:mb-4">
                        <h3 class="text-base sm:text-lg font-semibold">{{ __('EXPIRED') }}</h3>
                        <span class="text-2xl sm:text-3xl font-bold text-yellow-300">{{ $expiredCount }}</span>
                    </div>
                    <div class="space-y-2 max-h-48 overflow-y-auto">
                        @forelse($expiredBatches as $batch)
                        <div class="text-xs sm:text-sm bg-red-700/30 rounded p-2">
                            <div class="font-medium">{{ $batch->product->name ?? 'N/A' }}</div>
                            <div class="text-red-100 text-xs mt-1">{{ $batch->expiry_date->format('d M Y') }}</div>
                        </div>
                        @empty
                        <p class="text-sm text-red-100">{{ __('No expired items') }}</p>
                        @endforelse
                    </div>
                </div>
                @endif
            </div>

            <!-- Bottom Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 mb-6">
                <!-- Expiring Soon - Only show if user can view inventory/products -->
                @if($canViewInventory ?? false || $canViewProducts ?? false)
                <div class="bg-gradient-to-br from-red-800 to-rose-900 dark:from-red-900 dark:to-rose-950 rounded-lg p-4 sm:p-6 shadow-lg text-white border border-red-700">
                    <div class="flex justify-between items-center mb-3 sm:mb-4">
                        <h3 class="text-base sm:text-lg font-semibold">{{ __('EXPIRING SOON') }}</h3>
                        <span class="text-2xl sm:text-3xl font-bold text-yellow-300">{{ $expiringCount }}</span>
                    </div>
                    <div class="space-y-2">
                        @foreach($expiringByMonth as $month => $count)
                        <div class="flex justify-between text-xs sm:text-sm bg-red-900/30 rounded p-2">
                            <span>{{ $month }}</span>
                            <span class="font-semibold">({{ $count }})</span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Financial Summary - Only show if user can view financial/reports -->
                @if($canViewFinancial ?? false || $canViewReports ?? false)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <!-- Invoices & Paid -->
                    <div
                        class="bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 rounded-lg p-4 sm:p-6 shadow-lg border-2 border-blue-300 dark:border-blue-700">
                        <div class="flex items-center gap-2 sm:gap-3 mb-3 sm:mb-4">
                            <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-blue-500 flex items-center justify-center shadow-md">
                                <svg class="w-4 h-4 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                    </path>
                                </svg>
                            </div>
                            <div>
                                <div class="text-xs sm:text-sm text-blue-700 dark:text-blue-400 font-medium">{{ __('INVOICES') }}</div>
                                <div class="text-xl sm:text-2xl font-bold text-blue-900 dark:text-blue-300">{{ number_format($totalInvoices) }}</div>
                            </div>
                        </div>
                        <div class="mt-3 sm:mt-4 bg-white dark:bg-gray-800 rounded p-2 sm:p-3 shadow-sm">
                            <div class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 mb-1">{{ __('PAID') }}</div>
                            <div class="text-lg sm:text-xl font-bold text-green-700 dark:text-green-400">{{ $currencySymbol }}{{
                                number_format($totalPaid, 2) }}</div>
                        </div>
                    </div>

                    <!-- Discount, Dues, Refund -->
                    <div
                        class="bg-gradient-to-br from-slate-50 to-gray-50 dark:from-gray-800 dark:to-gray-800 rounded-lg p-4 sm:p-6 shadow-lg border-2 border-gray-300 dark:border-gray-700">
                        <div class="space-y-3 sm:space-y-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-orange-100 dark:bg-orange-900/50 flex items-center justify-center">
                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4">
                                            </path>
                                        </svg>
                                    </div>
                                    <span class="text-xs sm:text-sm text-gray-600 dark:text-gray-400">{{ __('DISCOUNT') }}</span>
                                </div>
                                <span class="text-base sm:text-lg font-bold text-gray-800 dark:text-gray-200">{{ $currencySymbol }}{{ number_format($totalDiscount, 2)
                                    }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-red-100 dark:bg-red-900/50 flex items-center justify-center">
                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <span class="text-xs sm:text-sm text-gray-600 dark:text-gray-400">{{ __('DUES') }}</span>
                                </div>
                                <span class="text-base sm:text-lg font-bold text-red-600 dark:text-red-400">{{ $currencySymbol }}{{
                                    number_format($totalDues, 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-red-100 dark:bg-red-900/50 flex items-center justify-center">
                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                                        </svg>
                                    </div>
                                    <span class="text-xs sm:text-sm text-gray-600 dark:text-gray-400">{{ __('REFUND') }}</span>
                                </div>
                                <span class="text-base sm:text-lg font-bold text-red-600 dark:text-red-400">{{ $currencySymbol }}{{ number_format($totalRefunds, 2)
                                    }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- Return/Refund History - Only show if user can view sales -->
            @if($canViewSales ?? false)
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 sm:p-6 shadow-lg mb-6">
                <div class="flex justify-between items-center mb-3 sm:mb-4 flex-wrap gap-2">
                    <h3 class="text-base sm:text-lg font-semibold text-gray-800 dark:text-gray-200">{{ __('Return/Refund History') }}</h3>
                    <a href="{{ route('admin.reports.index') }}" class="text-xs sm:text-sm text-blue-600 dark:text-blue-400 hover:underline">{{ __('See All') }}</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left py-2 text-gray-600">{{ __('Invoice #') }}</th>
                                <th class="text-left py-2 text-gray-600">{{ __('Customer') }}</th>
                                <th class="text-left py-2 text-gray-600">{{ __('Amount') }}</th>
                                <th class="text-left py-2 text-gray-600">{{ __('Date') }}</th>
                                <th class="text-left py-2 text-gray-600">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($returnHistory as $sale)
                            <tr class="border-b">
                                <td class="py-2">
                                    <a href="{{ route('admin.pos.invoice.show', $sale) }}"
                                        class="text-blue-600 hover:underline">
                                        {{ $sale->invoice_no }}
                                    </a>
                                </td>
                                <td class="py-2 text-gray-800">{{ $sale->customer->name ?? __('Walking Customer') }}</td>
                                <td class="py-2 font-semibold text-red-600">{{ $currencySymbol }}{{
                                    number_format($sale->grand_total, 2) }}
                                </td>
                                <td class="py-2 text-gray-600">{{ $sale->refunded_at?->format('M d, Y') ??
                                    $sale->created_at->format('M d, Y') }}</td>
                                <td class="py-2">
                                    <span class="px-2 py-1 rounded text-xs font-semibold bg-red-100 text-red-700">
                                        {{ strtoupper($sale->status) }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-gray-500">{{ __('No return/refund history') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            <!-- Quick Access Modules -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
                @can('pos.view')
                <a href="{{ route('admin.pos.dashboard', (session('current_store_id') && session('store_context') === 'store') ? ['store_id' => session('current_store_id')] : []) }}"
                    class="bg-white dark:bg-gray-800 rounded-lg p-3 sm:p-4 shadow hover:shadow-lg transition-all text-center border border-gray-200 dark:border-gray-700 hover:border-blue-300 dark:hover:border-blue-600">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-gradient-to-br from-blue-500 to-blue-600 mx-auto mb-2 flex items-center justify-center shadow-md">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                    </div>
                    <div class="text-xs sm:text-sm font-semibold text-gray-800 dark:text-gray-200">{{ __('POS') }}</div>
                </a>
                @endcan

                @can('products.view')
                <a href="{{ route('admin.products.index') }}"
                    class="bg-white dark:bg-gray-800 rounded-lg p-3 sm:p-4 shadow hover:shadow-lg transition-all text-center border border-gray-200 dark:border-gray-700 hover:border-green-300 dark:hover:border-green-600">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-gradient-to-br from-green-500 to-emerald-600 mx-auto mb-2 flex items-center justify-center shadow-md">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                    </div>
                    <div class="text-xs sm:text-sm font-semibold text-gray-800 dark:text-gray-200">{{ __('Products') }}</div>
                </a>
                @endcan

                @can('purchase.view')
                <a href="{{ route('admin.purchase.index') }}"
                    class="bg-white dark:bg-gray-800 rounded-lg p-3 sm:p-4 shadow hover:shadow-lg transition-all text-center border border-gray-200 dark:border-gray-700 hover:border-purple-300 dark:hover:border-purple-600">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-gradient-to-br from-purple-500 to-purple-600 mx-auto mb-2 flex items-center justify-center shadow-md">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                            </path>
                        </svg>
                    </div>
                    <div class="text-xs sm:text-sm font-semibold text-gray-800 dark:text-gray-200">{{ __('Purchase') }}</div>
                </a>
                @endcan

                @can('prescriptions.view')
                <a href="{{ route('admin.prescription.index') }}"
                    class="bg-white dark:bg-gray-800 rounded-lg p-3 sm:p-4 shadow hover:shadow-lg transition-all text-center border border-gray-200 dark:border-gray-700 hover:border-red-300 dark:hover:border-red-600">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-gradient-to-br from-red-500 to-rose-600 mx-auto mb-2 flex items-center justify-center shadow-md">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                            </path>
                        </svg>
                    </div>
                    <div class="text-xs sm:text-sm font-semibold text-gray-800 dark:text-gray-200">{{ __('Prescription') }}</div>
                </a>
                @endcan

                @can('reports.view')
                <a href="{{ route('admin.reports.index') }}"
                    class="bg-white dark:bg-gray-800 rounded-lg p-3 sm:p-4 shadow hover:shadow-lg transition-all text-center border border-gray-200 dark:border-gray-700 hover:border-yellow-300 dark:hover:border-yellow-600">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-gradient-to-br from-yellow-500 to-amber-600 mx-auto mb-2 flex items-center justify-center shadow-md">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z">
                            </path>
                        </svg>
                    </div>
                    <div class="text-xs sm:text-sm font-semibold text-gray-800 dark:text-gray-200">{{ __('Reports') }}</div>
                </a>
                @endcan

                @php
                // Check if we're in store context and if it's the default store
                $isStoreContext = session('store_context') === 'store' && session('current_store_id');
                $isDefaultStore = false;
                if ($isStoreContext && \App\Support\MultiStoreHelper::available()) {
                    $currentStore = \Modules\MultiStore\Models\Store::find(session('current_store_id'));
                    $isDefaultStore = $currentStore && $currentStore->is_default;
                }
                // User Management: Only show for Default Store or when not in store context (Main PMS)
                $showUserManagement = !$isStoreContext || $isDefaultStore;
                @endphp
                @can('users.view')
                @if($showUserManagement)
                <a href="{{ route('admin.users.index') }}"
                    class="bg-white dark:bg-gray-800 rounded-lg p-3 sm:p-4 shadow hover:shadow-lg transition-all text-center border border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-600">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-gradient-to-br from-indigo-500 to-indigo-600 mx-auto mb-2 flex items-center justify-center shadow-md">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z">
                            </path>
                        </svg>
                    </div>
                    <div class="text-xs sm:text-sm font-semibold text-gray-800 dark:text-gray-200">{{ __('Users') }}</div>
                </a>
                @endif
                @endcan
            </div>
        </div>
    </div>

    <script>
        const profitLossData = {
            today: @json($profitLossToday),
            yesterday: @json($profitLossYesterday),
            week: @json($profitLossWeek),
            month: @json($profitLossMonth)
        };

        function loadProfitLoss(period) {
            const data = profitLossData[period];
            if (!data) return;

            // Update button states
            document.querySelectorAll('[id^="pl"]').forEach(btn => {
                btn.classList.remove('bg-yellow-400', 'text-gray-900', 'font-semibold');
                btn.classList.add('border', 'border-gray-300', 'text-gray-600');
            });
            document.getElementById('pl' + period.charAt(0).toUpperCase() + period.slice(1)).classList.add('bg-yellow-400', 'text-gray-900', 'font-semibold');
            document.getElementById('pl' + period.charAt(0).toUpperCase() + period.slice(1)).classList.remove('border', 'border-gray-300', 'text-gray-600');

            // Update content
            const periodLabel = period.charAt(0).toUpperCase() + period.slice(1);
            const netProfit = parseFloat(data.net_profit || 0);
            const revenue = parseFloat(data.total_revenue || 0);
            const cost = parseFloat(data.total_cost || 0);

            const profitColor = netProfit >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400';
            const bgColor = netProfit >= 0 ? 'from-emerald-50 to-green-50 dark:from-emerald-900/20 dark:to-green-900/20' : 'from-red-50 to-rose-50 dark:from-red-900/20 dark:to-rose-900/20';
            const borderColor = netProfit >= 0 ? 'border-green-300 dark:border-green-700' : 'border-red-300 dark:border-red-700';

            const currencySymbol = @json($currencySymbol);
            document.getElementById('profitLossContent').innerHTML = `
                <div class="text-center">
                    <div class="text-2xl sm:text-3xl font-bold ${profitColor}">
                        ${currencySymbol}${netProfit.toFixed(2)}
                    </div>
                    <div class="text-xs ${netProfit >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'} mt-1 font-medium">{{ __('Net Profit') }} (${periodLabel})</div>
                    <div class="grid grid-cols-2 gap-2 sm:gap-3 mt-3 sm:mt-4 text-xs">
                        <div class="bg-white dark:bg-gray-800 rounded p-2 shadow-sm">
                            <div class="text-gray-600 dark:text-gray-400 mb-1">{{ __('Revenue') }}</div>
                            <div class="font-bold text-gray-900 dark:text-white">${currencySymbol}${revenue.toFixed(2)}</div>
                        </div>
                        <div class="bg-white dark:bg-gray-800 rounded p-2 shadow-sm">
                            <div class="text-gray-600 dark:text-gray-400 mb-1">{{ __('Cost') }}</div>
                            <div class="font-bold text-red-600 dark:text-red-400">${currencySymbol}${cost.toFixed(2)}</div>
                        </div>
                    </div>
                </div>
            `;

            // Update card background
            const card = document.querySelector('#profitLossContent').closest('.rounded-lg');
            if (card) {
                card.className = `bg-gradient-to-br ${bgColor} rounded-lg p-4 sm:p-6 shadow-lg border-2 ${borderColor}`;
            }
        }

        function filterRecentOrders(type) {
            // Hide all order lists
            document.getElementById('orders-all').style.display = 'none';
            document.getElementById('orders-sales').style.display = 'none';
            document.getElementById('orders-purchase').style.display = 'none';
            document.getElementById('orders-return').style.display = 'none';

            // Show selected order list
            document.getElementById('orders-' + type).style.display = 'block';

            // Update button states
            const buttons = ['all', 'sales', 'purchase', 'return'];
            buttons.forEach(btnType => {
                const btn = document.getElementById('filter-' + btnType);
                if (btnType === type) {
                    btn.classList.remove('bg-white', 'hover:bg-gray-50', 'text-gray-700');
                    btn.classList.add('bg-yellow-400', 'text-gray-900', 'font-semibold', 'shadow-sm');
                } else {
                    btn.classList.remove('bg-yellow-400', 'text-gray-900', 'font-semibold', 'shadow-sm');
                    btn.classList.add('bg-white', 'hover:bg-gray-50', 'text-gray-700');
                }
            });
        }
    </script>
</x-app-layout>
