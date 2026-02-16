@extends('multistore::layouts.superadmin')

@section('title')
Profit & Loss - Multi-Store Control Hub
@endsection

@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Enterprise Profit & Loss</h2>
        <div class="flex gap-3">
            <form method="GET" action="{{ route('superadmin.analytics.profit-loss') }}" class="flex gap-2 items-center">
                <input type="date" name="start_date" value="{{ $startDate }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <span class="text-gray-500">to</span>
                <input type="date" name="end_date" value="{{ $endDate }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium">
                    Filter
                </button>
            </form>
            <div class="flex gap-2">
                <a href="{{ route('superadmin.analytics.profit-loss.export.pdf', ['start_date' => $startDate, 'end_date' => $endDate]) }}" 
                    class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                    </svg>
                    Download PDF
                </a>
                <a href="{{ route('superadmin.analytics.profit-loss.export.excel', ['start_date' => $startDate, 'end_date' => $endDate]) }}" 
                    class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Download Excel
                </a>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Total Revenue</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($revenue, 2) }}</div>
            <div class="text-xs text-gray-500 mt-1">Network-wide</div>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-red-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Total Cost</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($cost, 2) }}</div>
            <div class="text-xs text-gray-500 mt-1">Purchases</div>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-orange-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Expenses</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($expenses, 2) }}</div>
            <div class="text-xs text-gray-500 mt-1">Operational</div>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 {{ $netProfit >= 0 ? 'border-blue-500' : 'border-red-500' }}">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Net Profit</h3>
            <div class="text-2xl font-bold {{ $netProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                {{ $currencySymbol }}{{ number_format($netProfit, 2) }}
            </div>
            <div class="text-xs text-gray-500 mt-1">{{ number_format($profitMargin, 2) }}% margin</div>
        </div>
    </div>

    <!-- Financial Breakdown -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Financial Breakdown</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="p-4 bg-green-50 rounded-lg">
                <div class="text-sm text-gray-600 mb-1">Gross Profit</div>
                <div class="text-xl font-bold text-green-600">{{ $currencySymbol }}{{ number_format($grossProfit, 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">Revenue - Cost</div>
            </div>
            <div class="p-4 bg-orange-50 rounded-lg">
                <div class="text-sm text-gray-600 mb-1">Total Expenses</div>
                <div class="text-xl font-bold text-orange-600">{{ $currencySymbol }}{{ number_format($expenses, 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">Operational costs</div>
            </div>
            <div class="p-4 bg-blue-50 rounded-lg">
                <div class="text-sm text-gray-600 mb-1">Net Profit</div>
                <div class="text-xl font-bold {{ $netProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    {{ $currencySymbol }}{{ number_format($netProfit, 2) }}
                </div>
                <div class="text-xs text-gray-500 mt-1">Gross Profit - Expenses</div>
            </div>
        </div>
    </div>

    <!-- Branch P&L Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Profit & Loss by Branch</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Branch</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Revenue</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Cost</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Expenses</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Gross Profit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Net Profit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Margin</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <!-- Main PMS Store -->
                    @if($mainPmsRevenue > 0 || $mainPmsCost > 0 || $mainPmsExpenses > 0)
                    <tr class="hover:bg-gray-50 bg-blue-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">Main PMS Store</div>
                            <div class="text-xs text-gray-500">MAIN</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-green-600">{{ $currencySymbol }}{{ number_format($mainPmsRevenue, 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-red-600">{{ $currencySymbol }}{{ number_format($mainPmsCost, 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-orange-600">{{ $currencySymbol }}{{ number_format($mainPmsExpenses, 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-blue-600">{{ $currencySymbol }}{{ number_format($mainPmsGrossProfit, 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium {{ $mainPmsNetProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $currencySymbol }}{{ number_format($mainPmsNetProfit, 2) }}
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm {{ $mainPmsProfitMargin >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($mainPmsProfitMargin, 2) }}%
                            </div>
                        </td>
                    </tr>
                    @endif
                    
                    @forelse($storeBreakdown as $store)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $store['store']->name }}</div>
                            <div class="text-xs text-gray-500">{{ $store['store']->code }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-green-600">{{ $currencySymbol }}{{ number_format($store['revenue'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-red-600">{{ $currencySymbol }}{{ number_format($store['cost'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-orange-600">{{ $currencySymbol }}{{ number_format($store['expenses'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-blue-600">{{ $currencySymbol }}{{ number_format($store['gross_profit'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium {{ $store['net_profit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $currencySymbol }}{{ number_format($store['net_profit'], 2) }}
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm {{ $store['profit_margin'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($store['profit_margin'], 2) }}%
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">No profit/loss data available for branches</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
