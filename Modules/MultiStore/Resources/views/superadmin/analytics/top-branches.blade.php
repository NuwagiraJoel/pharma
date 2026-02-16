@extends('multistore::layouts.superadmin')

@section('title')
Top Branches - Multi-Store Control Hub
@endsection

@section('content')
@php
    $currency = \App\Models\Setting::get('currency', 'USD');
    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    $isFreshInstall = \Modules\MultiStore\Models\Store::whereNull('deleted_at')->count() === 0;
    
    // Use date range from controller, or default to last 30 days
    $dateFrom = isset($start) ? $start : now()->subDays(30);
    $dateTo = isset($end) ? $end : now();
    
    $topBranches = [];
    if ($isFreshInstall) {
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $sales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->whereNull('store_id')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->get();
                
            $topBranches[] = [
                'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN'],
                'sales' => $sales->sum('grand_total'),
                'transactions' => $sales->count(),
                'avg_transaction' => $sales->count() > 0 ? $sales->sum('grand_total') / $sales->count() : 0,
            ];
        }
    } else {
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $sales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->whereNull('store_id')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->get();
                
            $topBranches[] = [
                'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN'],
                'sales' => $sales->sum('grand_total'),
                'transactions' => $sales->count(),
                'avg_transaction' => $sales->count() > 0 ? $sales->sum('grand_total') / $sales->count() : 0,
            ];
        }

        $stores = \Modules\MultiStore\Models\Store::whereNull('deleted_at')->where('is_default', false)->get();
        foreach ($stores as $store) {
            if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                $sales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->get();
                    
                $topBranches[] = [
                    'store' => $store,
                    'sales' => $sales->sum('grand_total'),
                    'transactions' => $sales->count(),
                    'avg_transaction' => $sales->count() > 0 ? $sales->sum('grand_total') / $sales->count() : 0,
                ];
            }
        }
    }
    
    // Sort by sales descending
    usort($topBranches, function($a, $b) {
        return $b['sales'] <=> $a['sales'];
    });
    
    $maxSales = !empty($topBranches) ? max(array_column($topBranches, 'sales')) : 1;
@endphp

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Top Performing Branches</h2>
        <form method="GET" action="{{ route('superadmin.analytics.top-branches') }}" class="flex gap-2 items-center">
            <input type="date" name="start_date" value="{{ $startDate ?? now()->startOfMonth()->format('Y-m-d') }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <span class="text-gray-500">to</span>
            <input type="date" name="end_date" value="{{ $endDate ?? now()->endOfMonth()->format('Y-m-d') }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium">
                Filter
            </button>
        </form>
    </div>

    <!-- Top Branches Leaderboard -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Branch Leaderboard</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rank</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Branch</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Sales</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Transactions</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Avg. Transaction</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Performance</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($topBranches as $index => $branch)
                    @php
                        $percentage = $maxSales > 0 ? ($branch['sales'] / $maxSales * 100) : 0;
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                @if($index === 0)
                                <span class="w-8 h-8 rounded-full bg-yellow-400 flex items-center justify-center">
                                    <span class="text-gray-900 font-bold text-sm">1</span>
                                </span>
                                @elseif($index === 1)
                                <span class="w-8 h-8 rounded-full bg-gray-300 flex items-center justify-center">
                                    <span class="text-gray-900 font-bold text-sm">2</span>
                                </span>
                                @elseif($index === 2)
                                <span class="w-8 h-8 rounded-full bg-orange-300 flex items-center justify-center">
                                    <span class="text-gray-900 font-bold text-sm">3</span>
                                </span>
                                @else
                                <span class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center">
                                    <span class="text-gray-700 font-bold text-sm">{{ $index + 1 }}</span>
                                </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $branch['store']->name }}</div>
                            <div class="text-xs text-gray-500">{{ $branch['store']->code }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-gray-900">{{ $currencySymbol }}{{ number_format($branch['sales'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ number_format($branch['transactions'], 0) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ $currencySymbol }}{{ number_format($branch['avg_transaction'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-600 h-2 rounded-full" style="width: {{ $percentage }}%"></div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No branch data available</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
