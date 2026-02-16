@extends('multistore::layouts.superadmin')

@section('title')
Sales Performance - Multi-Store Control Hub
@endsection

@section('content')
@php
    $currency = \App\Models\Setting::get('currency', 'USD');
    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    $isFreshInstall = \Modules\MultiStore\Models\Store::whereNull('deleted_at')->count() === 0;
    
    // Use date range from controller, or default to last 30 days
    $dateFrom = isset($start) ? $start : now()->subDays(30);
    $dateTo = isset($end) ? $end : now();
    $today = $dateTo->copy()->startOfDay();
    $yesterday = $dateTo->copy()->subDay()->startOfDay();
    $lastWeek = $dateTo->copy()->subWeek()->startOfDay();
    $lastMonth = $dateFrom->copy()->startOfDay();
    
    $performanceData = [];
    if ($isFreshInstall) {
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $performanceData[] = [
                'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN'],
                'today' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->sum('grand_total'),
                'yesterday' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$yesterday, $today])
                    ->sum('grand_total'),
                'last_week' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->sum('grand_total'),
                'last_month' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->sum('grand_total'),
            ];
        }
    } else {
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $performanceData[] = [
                'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN'],
                'today' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->sum('grand_total'),
                'yesterday' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$yesterday, $today])
                    ->sum('grand_total'),
                'last_week' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->sum('grand_total'),
                'last_month' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->sum('grand_total'),
            ];
        }

        $stores = \Modules\MultiStore\Models\Store::whereNull('deleted_at')->where('is_default', false)->get();
        foreach ($stores as $store) {
            if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                $performanceData[] = [
                    'store' => $store,
                    'today' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                        ->whereNull('voided_at')
                        ->where('store_id', $store->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->sum('grand_total'),
                    'yesterday' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                        ->whereNull('voided_at')
                        ->where('store_id', $store->id)
                        ->whereBetween('created_at', [$yesterday, $today])
                        ->sum('grand_total'),
                    'last_week' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                        ->whereNull('voided_at')
                        ->where('store_id', $store->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->sum('grand_total'),
                    'last_month' => \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                        ->whereNull('voided_at')
                        ->where('store_id', $store->id)
                        ->whereBetween('created_at', [$dateFrom, $dateTo])
                        ->sum('grand_total'),
                ];
            }
        }
    }
@endphp

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Sales Performance Analytics</h2>
        <form method="GET" action="{{ route('superadmin.analytics.sales-performance') }}" class="flex gap-2 items-center">
            <input type="date" name="start_date" value="{{ $startDate ?? now()->startOfMonth()->format('Y-m-d') }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <span class="text-gray-500">to</span>
            <input type="date" name="end_date" value="{{ $endDate ?? now()->endOfMonth()->format('Y-m-d') }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium">
                Filter
            </button>
        </form>
    </div>

    <!-- Performance Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Sales Performance by Branch</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Branch</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Today</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Yesterday</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Last 7 Days</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Last 30 Days</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Change</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($performanceData as $data)
                    @php
                        $change = $data['yesterday'] > 0 ? (($data['today'] - $data['yesterday']) / $data['yesterday'] * 100) : 0;
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $data['store']->name }}</div>
                            <div class="text-xs text-gray-500">{{ $data['store']->code }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-gray-900">{{ $currencySymbol }}{{ number_format($data['today'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ $currencySymbol }}{{ number_format($data['yesterday'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ $currencySymbol }}{{ number_format($data['last_week'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ $currencySymbol }}{{ number_format($data['last_month'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            @if($change > 0)
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                +{{ number_format($change, 1) }}%
                            </span>
                            @elseif($change < 0)
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                {{ number_format($change, 1) }}%
                            </span>
                            @else
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                0%
                            </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No performance data available</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
