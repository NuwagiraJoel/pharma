@extends('multistore::layouts.superadmin')

@section('title')
Multi-Store Control Hub - Dashboard
@endsection

@section('content')
@php
    // Calculate max sales for progress bars
    $salesValues = array_column($branchSales ?? [], 'sales');
    $salesValues = array_filter($salesValues, function($val) { return is_numeric($val); });
    $maxSales = !empty($salesValues) ? max($salesValues) : 1;
@endphp

<div class="space-y-4 md:space-y-6">
    <!-- First Row: Summary Statistics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
        <!-- Total Network Sales -->
        <div class="bg-white rounded-lg shadow-md p-4 md:p-6 border-l-4" style="border-left-color: #003F75;">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-medium text-gray-600">Total Network Sales</h3>
                <div class="w-10 h-10 rounded-full flex items-center justify-center" style="background-color: rgba(0, 63, 117, 0.1);">
                    <svg class="w-5 h-5" style="color: #003F75;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($networkSales, 2) }}</div>
            <div class="text-xs text-gray-500 mt-1">{{ $networkTransactions }} transactions (30 days)</div>
        </div>

        <!-- Active Stores -->
        <div class="bg-white rounded-lg shadow-md p-4 md:p-6 border-l-4" style="border-left-color: #00BF7D;">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-medium text-gray-600">Active Stores</h3>
                <div class="w-10 h-10 rounded-full flex items-center justify-center" style="background-color: rgba(0, 191, 125, 0.1);">
                    <svg class="w-5 h-5" style="color: #00BF7D;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                </div>
            </div>
            <div class="text-2xl font-bold text-gray-900">{{ $stats['active_stores'] }}</div>
            <div class="text-xs text-gray-500 mt-1">of {{ $stats['total_stores'] }} total stores</div>
        </div>

        <!-- Global Low Stock -->
        <div class="bg-white rounded-lg shadow-md p-4 md:p-6 border-l-4" style="border-left-color: #FF6600;">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-medium text-gray-600">Global Low Stock</h3>
                <div class="w-10 h-10 rounded-full flex items-center justify-center" style="background-color: rgba(255, 102, 0, 0.1);">
                    <svg class="w-5 h-5" style="color: #FF6600;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
            </div>
            <div class="text-2xl font-bold text-gray-900">{{ $lowStockCount }}</div>
            <div class="text-xs text-gray-500 mt-1">Items need attention</div>
        </div>

        <!-- Total Network Balance -->
        <div class="bg-white rounded-lg shadow-md p-4 md:p-6 border-l-4" style="border-left-color: #6929C4;">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-medium text-gray-600">Total Network Balance</h3>
                <div class="w-10 h-10 rounded-full flex items-center justify-center" style="background-color: rgba(105, 41, 196, 0.1);">
                    <svg class="w-5 h-5" style="color: #6929C4;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
            </div>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($networkBalance, 2) }}</div>
            <div class="text-xs text-gray-500 mt-1">Cash: {{ $currencySymbol }}{{ number_format($networkCash, 2) }}</div>
        </div>
    </div>

    <!-- Second Row: Performance & Financials -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 md:gap-4">
        <!-- Sales Comparison by Branch -->
        <div class="bg-white rounded-lg shadow-md p-4 md:p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Sales Comparison by Branch (Last 30 Days)</h3>
            <div class="space-y-4">
                @if(!empty($branchSales))
                @foreach($branchSales as $branch)
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <span class="text-sm font-medium text-gray-700">{{ $branch['store']->name }}</span>
                        <span class="text-sm font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($branch['sales'], 2) }}</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        @php
                            $branchSalesValue = is_numeric($branch['sales']) ? (float)$branch['sales'] : 0;
                            $percentage = $maxSales > 0 ? ($branchSalesValue / $maxSales * 100) : 0;
                        @endphp
                        <div class="bg-blue-600 h-2 rounded-full" style="width: {{ $percentage }}%"></div>
                    </div>
                </div>
                @endforeach
                @else
                <p class="text-sm text-gray-500 text-center py-4">No sales data available</p>
                @endif
            </div>
        </div>

        <!-- Revenue vs Cost -->
        <div class="bg-white rounded-lg shadow-md p-4 md:p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Revenue vs Cost (Network-wide)</h3>
            <div class="space-y-4">
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <span class="text-sm font-medium text-gray-700">Revenue</span>
                        <span class="text-sm font-bold text-green-600">{{ $currencySymbol }}{{ number_format($revenue, 2) }}</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="bg-green-600 h-2 rounded-full" style="width: 100%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <span class="text-sm font-medium text-gray-700">Cost</span>
                        <span class="text-sm font-bold text-orange-600">{{ $currencySymbol }}{{ number_format($cost, 2) }}</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="bg-orange-600 h-2 rounded-full" style="width: {{ $revenue > 0 ? ($cost / $revenue * 100) : 0 }}%"></div>
                    </div>
                </div>
                <div class="pt-2 border-t">
                    <div class="flex justify-between items-center">
                        <span class="text-sm font-medium text-gray-700">Net Profit</span>
                        <span class="text-lg font-bold text-blue-600">{{ $currencySymbol }}{{ number_format($netProfit, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Third Row: Activity & Top Performers -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 md:gap-4">
        <!-- Recent Activity Feed -->
        <div class="bg-white rounded-lg shadow-md p-4 md:p-6 flex flex-col">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Recent Activity Feed</h3>
            <div class="space-y-3 overflow-y-auto max-h-96 flex-1">
                @if(!empty($recentActivity))
                @foreach($recentActivity as $activity)
                <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0
                        {{ $activity['icon'] === 'dollar' ? 'bg-yellow-100' : 'bg-blue-100' }}">
                        @if($activity['icon'] === 'dollar')
                        <svg class="w-4 h-4 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        @else
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                        @endif
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-800">{{ $activity['message'] }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ $activity['time'] }}</p>
                    </div>
                </div>
                @endforeach
                @else
                <p class="text-sm text-gray-500 text-center py-4">No recent activity</p>
                @endif
            </div>
        </div>

        <!-- Top Performing Stores -->
        <div class="bg-white rounded-lg shadow-md p-4 md:p-6 flex flex-col">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Top Performing Stores</h3>
            <div class="space-y-3 overflow-y-auto max-h-96 flex-1">
                @if(!empty($topStores))
                @foreach($topStores as $index => $topStore)
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-yellow-400 flex items-center justify-center">
                            <span class="text-gray-900 font-bold text-sm">{{ $index + 1 }}</span>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-800">{{ $topStore['store']->name }}</p>
                            <p class="text-xs text-gray-500">{{ $topStore['transactions'] }} transactions</p>
                        </div>
                    </div>
                    <div class="text-sm font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($topStore['sales'], 2) }}</div>
                </div>
                @endforeach
                @else
                <p class="text-sm text-gray-500 text-center py-4">No store performance data available</p>
                @endif
                <a href="{{ route('superadmin.analytics.top-branches') }}" class="block text-center text-sm text-blue-600 hover:underline mt-2">
                    View Full Leaderboard →
                </a>
            </div>
        </div>
    </div>

    <!-- Fourth Row: Quick Actions -->
    <div class="bg-white rounded-lg shadow-md p-4 md:p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-3 md:mb-4">Quick Actions</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2 md:gap-3">
            <a href="{{ route('superadmin.stores.create') }}" class="flex flex-col items-center justify-center p-4 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                <svg class="w-6 h-6 text-blue-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span class="text-sm font-medium text-gray-700">Add Store</span>
            </a>
            <a href="{{ route('superadmin.users.index') }}" class="flex flex-col items-center justify-center p-4 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                <svg class="w-6 h-6 text-gray-700 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                </svg>
                <span class="text-sm font-medium text-gray-700">User Management</span>
            </a>
            <a href="{{ route('superadmin.inventory.global-stock') }}" class="flex flex-col items-center justify-center p-4 bg-green-50 border border-green-200 rounded-lg hover:bg-green-100 transition-colors">
                <svg class="w-6 h-6 text-green-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
                <span class="text-sm font-medium text-gray-700">Global Stock</span>
            </a>
            <a href="{{ route('superadmin.transfer.create') }}" class="flex flex-col items-center justify-center p-4 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                <svg class="w-6 h-6 text-gray-700 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                </svg>
                <span class="text-sm font-medium text-gray-700">Transfer Stock</span>
            </a>
            <a href="{{ route('superadmin.analytics.profit-loss') }}" class="flex flex-col items-center justify-center p-4 bg-orange-50 border border-orange-200 rounded-lg hover:bg-orange-100 transition-colors">
                <svg class="w-6 h-6 text-orange-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
                <span class="text-sm font-medium text-gray-700">Profit & Loss</span>
            </a>
        </div>
    </div>
</div>
@endsection
