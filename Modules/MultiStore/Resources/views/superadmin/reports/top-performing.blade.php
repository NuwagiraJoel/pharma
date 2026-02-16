@extends('multistore::layouts.superadmin')

@section('title')
Top Performing - Multi-Store Control Hub
@endsection

@section('content')
@php
    $currency = \App\Models\Setting::get('currency', 'USD');
    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    $isFreshInstall = \Modules\MultiStore\Models\Store::whereNull('deleted_at')->count() === 0;
    
    // Use date range from controller (Carbon instances)
    $dateFrom = $start ?? now()->subDays(30);
    $dateTo = $end ?? now();
    
    // Ensure they are Carbon instances
    if (!$dateFrom instanceof \Carbon\Carbon) {
        $dateFrom = \Carbon\Carbon::parse($dateFrom);
    }
    if (!$dateTo instanceof \Carbon\Carbon) {
        $dateTo = \Carbon\Carbon::parse($dateTo);
    }
    
    // Get top performing stores
    $topStores = [];
    if ($isFreshInstall) {
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $sales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->whereNull('store_id')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->get();
                
            $topStores[] = [
                'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN'],
                'sales' => $sales->sum('grand_total'),
                'transactions' => $sales->count(),
                'growth' => 0, // Can't calculate growth on fresh install
            ];
        }
    } else {
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $currentSales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->whereNull('store_id')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('grand_total');
                
            $periodDuration = $dateFrom->diffInDays($dateTo);
            $previousPeriodEnd = $dateFrom->copy()->subDay();
            $previousPeriodStart = $previousPeriodEnd->copy()->subDays($periodDuration);
            
            $previousSales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->whereNull('store_id')
                ->whereBetween('created_at', [$previousPeriodStart, $previousPeriodEnd])
                ->sum('grand_total');
                
            $growth = $previousSales > 0 ? (($currentSales - $previousSales) / $previousSales * 100) : 0;
            
            $topStores[] = [
                'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN'],
                'sales' => $currentSales,
                'transactions' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->count(),
                'growth' => $growth,
            ];
        }

        $stores = \Modules\MultiStore\Models\Store::whereNull('deleted_at')->where('is_default', false)->get();
        foreach ($stores as $store) {
            if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                $currentSales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->sum('grand_total');
                    
                // Calculate previous period sales (same duration before the selected period)
                $periodDuration = $dateFrom->diffInDays($dateTo);
                $previousPeriodEnd = $dateFrom->copy()->subDay();
                $previousPeriodStart = $previousPeriodEnd->copy()->subDays($periodDuration);
                
                $previousSales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$previousPeriodStart, $previousPeriodEnd])
                    ->sum('grand_total');
                    
                $growth = $previousSales > 0 ? (($currentSales - $previousSales) / $previousSales * 100) : 0;
                
                $topStores[] = [
                    'store' => $store,
                    'sales' => $currentSales,
                    'transactions' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                        ->whereNull('voided_at')
                        ->where('store_id', $store->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->count(),
                    'growth' => $growth,
                ];
            }
        }
    }
    
    // Sort by sales
    usort($topStores, function($a, $b) {
        return $b['sales'] <=> $a['sales'];
    });
@endphp

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Top Performing Report</h2>
        <form method="GET" action="{{ route('superadmin.reports.top-performing') }}" class="flex gap-2 items-center">
            <input type="date" name="start_date" value="{{ $startDate ?? now()->startOfMonth()->format('Y-m-d') }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <span class="text-gray-500">to</span>
            <input type="date" name="end_date" value="{{ $endDate ?? now()->endOfMonth()->format('Y-m-d') }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium">
                Filter
            </button>
        </form>
    </div>

    <!-- Top Performing Stores -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Top Performing Stores</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rank</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Store</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Sales</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Transactions</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Growth</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($topStores as $index => $store)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                @if($index === 0)
                                <span class="w-10 h-10 rounded-full bg-yellow-400 flex items-center justify-center">
                                    <svg class="w-6 h-6 text-gray-900" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                                    </svg>
                                </span>
                                @else
                                <span class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center">
                                    <span class="text-gray-700 font-bold text-sm">{{ $index + 1 }}</span>
                                </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $store['store']->name }}</div>
                            <div class="text-xs text-gray-500">{{ $store['store']->code }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-gray-900">{{ $currencySymbol }}{{ number_format($store['sales'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ number_format($store['transactions'], 0) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            @if($store['growth'] > 0)
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                +{{ number_format($store['growth'], 1) }}%
                            </span>
                            @elseif($store['growth'] < 0)
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                {{ number_format($store['growth'], 1) }}%
                            </span>
                            @else
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                N/A
                            </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">No performance data available</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
