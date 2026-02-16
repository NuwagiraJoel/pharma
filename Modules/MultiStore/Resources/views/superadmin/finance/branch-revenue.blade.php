@extends('multistore::layouts.superadmin')

@section('title')
Branch Revenue - Multi-Store Control Hub
@endsection

@section('content')
@php
    $currency = \App\Models\Setting::get('currency', 'USD');
    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    $isFreshInstall = \Modules\MultiStore\Models\Store::whereNull('deleted_at')->count() === 0;
    
    // Use date range from controller, or default to last 30 days
    $dateFrom = isset($start) ? $start : now()->subDays(30);
    $dateTo = isset($end) ? $end : now();
    $sevenDaysAgo = $dateTo->copy()->subDays(7);
    $today = $dateTo->copy()->startOfDay();
    
    $branchRevenue = [];
    if ($isFreshInstall) {
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $mainPmsSales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->whereNull('store_id')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('grand_total');
                
            $branchRevenue[] = [
                'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN', 'id' => null],
                'revenue_30d' => $mainPmsSales,
                'revenue_7d' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->where('created_at', '>=', $sevenDaysAgo)
                    ->sum('grand_total'),
                'revenue_today' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->where('created_at', '>=', $today)
                    ->sum('grand_total'),
                'transactions_30d' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->count(),
            ];
        }
    } else {
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $branchRevenue[] = [
                'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN', 'id' => null],
                'revenue_30d' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->sum('grand_total'),
                'revenue_7d' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->where('created_at', '>=', $sevenDaysAgo)
                    ->sum('grand_total'),
                'revenue_today' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->where('created_at', '>=', $today)
                    ->sum('grand_total'),
                'transactions_30d' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->count(),
            ];
        }

        $stores = \Modules\MultiStore\Models\Store::whereNull('deleted_at')->where('is_default', false)->get();
        foreach ($stores as $store) {
            if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                $branchRevenue[] = [
                    'store' => $store,
                    'revenue_30d' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                        ->whereNull('voided_at')
                        ->where('store_id', $store->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->sum('grand_total'),
                    'revenue_7d' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                        ->whereNull('voided_at')
                        ->where('store_id', $store->id)
                        ->where('created_at', '>=', $sevenDaysAgo)
                        ->sum('grand_total'),
                    'revenue_today' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                        ->whereNull('voided_at')
                        ->where('store_id', $store->id)
                        ->where('created_at', '>=', $today)
                        ->sum('grand_total'),
                    'transactions_30d' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                        ->whereNull('voided_at')
                        ->where('store_id', $store->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->count(),
                ];
            }
        }
    }
    
    $totalRevenue = collect($branchRevenue)->sum('revenue_30d');
@endphp

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Branch Revenue Report</h2>
        <form method="GET" action="{{ route('superadmin.finance.branch-revenue') }}" class="flex gap-2 items-center">
            <input type="date" name="start_date" value="{{ $startDate ?? now()->startOfMonth()->format('Y-m-d') }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <span class="text-gray-500">to</span>
            <input type="date" name="end_date" value="{{ $endDate ?? now()->endOfMonth()->format('Y-m-d') }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium">
                Filter
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Total Revenue (Period)</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($totalRevenue, 2) }}</div>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Total Revenue (Last 7 Days)</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format(collect($branchRevenue)->sum('revenue_7d'), 2) }}</div>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Total Revenue (Today)</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format(collect($branchRevenue)->sum('revenue_today'), 2) }}</div>
        </div>
    </div>

    <!-- Branch Revenue Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Revenue by Branch</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Branch</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Today</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Last 7 Days</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Period Total</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Transactions</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Avg. Transaction</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($branchRevenue as $branch)
                    @php
                        $avgTransaction = $branch['transactions_30d'] > 0 ? $branch['revenue_30d'] / $branch['transactions_30d'] : 0;
                        $percentage = $totalRevenue > 0 ? ($branch['revenue_30d'] / $totalRevenue * 100) : 0;
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $branch['store']->name }}</div>
                            <div class="text-xs text-gray-500">{{ $branch['store']->code }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-gray-900">{{ $currencySymbol }}{{ number_format($branch['revenue_today'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-gray-900">{{ $currencySymbol }}{{ number_format($branch['revenue_7d'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-gray-900">{{ $currencySymbol }}{{ number_format($branch['revenue_30d'], 2) }}</div>
                            <div class="text-xs text-gray-500">{{ number_format($percentage, 1) }}% of total</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ number_format($branch['transactions_30d'], 0) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ $currencySymbol }}{{ number_format($avgTransaction, 2) }}</div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No revenue data available</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
