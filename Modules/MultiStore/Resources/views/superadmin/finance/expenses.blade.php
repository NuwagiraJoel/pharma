@extends('multistore::layouts.superadmin')

@section('title')
Expenses - Multi-Store Control Hub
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
    
    $branchExpenses = [];
    if ($isFreshInstall) {
        if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
            $mainPmsExpenses = \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                ->whereNull('store_id')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('grand_total');
                
            $branchExpenses[] = [
                'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN', 'id' => null],
                'expenses_30d' => $mainPmsExpenses,
                'expenses_7d' => \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                    ->whereNull('store_id')
                    ->where('created_at', '>=', $sevenDaysAgo)
                    ->sum('grand_total'),
                'expenses_today' => \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                    ->whereNull('store_id')
                    ->where('created_at', '>=', $today)
                    ->sum('grand_total'),
                'purchases_30d' => \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->count(),
            ];
        }
    } else {
        if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
            $branchExpenses[] = [
                'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN', 'id' => null],
                'expenses_30d' => \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->sum('grand_total'),
                'expenses_7d' => \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                    ->whereNull('store_id')
                    ->where('created_at', '>=', $sevenDaysAgo)
                    ->sum('grand_total'),
                'expenses_today' => \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                    ->whereNull('store_id')
                    ->where('created_at', '>=', $today)
                    ->sum('grand_total'),
                'purchases_30d' => \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->count(),
            ];
        }

        $stores = \Modules\MultiStore\Models\Store::whereNull('deleted_at')->where('is_default', false)->get();
        foreach ($stores as $store) {
            if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
                $branchExpenses[] = [
                    'store' => $store,
                    'expenses_30d' => \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                        ->where('store_id', $store->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->sum('grand_total'),
                    'expenses_7d' => \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                        ->where('store_id', $store->id)
                        ->where('created_at', '>=', $sevenDaysAgo)
                        ->sum('grand_total'),
                    'expenses_today' => \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                        ->where('store_id', $store->id)
                        ->where('created_at', '>=', $today)
                        ->sum('grand_total'),
                    'purchases_30d' => \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                        ->where('store_id', $store->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->count(),
                ];
            }
        }
    }
    
    $totalExpenses = collect($branchExpenses)->sum('expenses_30d');
@endphp

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Expenses Report</h2>
        <form method="GET" action="{{ route('superadmin.finance.expenses') }}" class="flex gap-2 items-center">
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
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-red-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Total Expenses (Period)</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($totalExpenses, 2) }}</div>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-orange-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Total Expenses (7 Days)</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format(collect($branchExpenses)->sum('expenses_7d'), 2) }}</div>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Total Expenses (Today)</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format(collect($branchExpenses)->sum('expenses_today'), 2) }}</div>
        </div>
    </div>

    <!-- Branch Expenses Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Expenses by Branch</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Branch</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Today</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Last 7 Days</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Period Total</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Purchases</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Avg. Purchase</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($branchExpenses as $branch)
                    @php
                        $avgPurchase = $branch['purchases_30d'] > 0 ? $branch['expenses_30d'] / $branch['purchases_30d'] : 0;
                        $percentage = $totalExpenses > 0 ? ($branch['expenses_30d'] / $totalExpenses * 100) : 0;
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $branch['store']->name }}</div>
                            <div class="text-xs text-gray-500">{{ $branch['store']->code }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-gray-900">{{ $currencySymbol }}{{ number_format($branch['expenses_today'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-gray-900">{{ $currencySymbol }}{{ number_format($branch['expenses_7d'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-gray-900">{{ $currencySymbol }}{{ number_format($branch['expenses_30d'], 2) }}</div>
                            <div class="text-xs text-gray-500">{{ number_format($percentage, 1) }}% of total</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ number_format($branch['purchases_30d'], 0) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ $currencySymbol }}{{ number_format($avgPurchase, 2) }}</div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No expenses data available</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
