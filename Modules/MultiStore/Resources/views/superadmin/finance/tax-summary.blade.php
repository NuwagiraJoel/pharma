@extends('multistore::layouts.superadmin')

@section('title')
Tax Summary - Multi-Store Control Hub
@endsection

@section('content')

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Tax Summary</h2>
        <form method="GET" action="{{ route('superadmin.finance.tax-summary') }}" class="flex gap-2 items-center">
            <input type="date" name="start_date" value="{{ $startDate }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <span class="text-gray-500">to</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium">
                Filter
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Total Tax Collected</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($totalTax, 2) }}</div>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Total Sales</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($totalSales, 2) }}</div>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Average Tax Rate</h3>
            <div class="text-2xl font-bold text-gray-900">{{ number_format($avgTaxRate, 2) }}%</div>
        </div>
    </div>

    <!-- Branch Tax Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Tax by Branch</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Branch</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Sales</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Tax Collected</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Tax Rate</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Transactions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($branchTax as $branch)
                    @php
                        $taxRate = $branch['total_sales'] > 0 ? ($branch['total_tax'] / $branch['total_sales'] * 100) : 0;
                        $percentage = $totalTax > 0 ? ($branch['total_tax'] / $totalTax * 100) : 0;
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $branch['store']->name }}</div>
                            <div class="text-xs text-gray-500">{{ $branch['store']->code }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-gray-900">{{ $currencySymbol }}{{ number_format($branch['total_sales'], 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-medium text-gray-900">{{ $currencySymbol }}{{ number_format($branch['total_tax'], 2) }}</div>
                            <div class="text-xs text-gray-500">{{ number_format($percentage, 1) }}% of total</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ number_format($taxRate, 2) }}%</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ number_format($branch['transactions'], 0) }}</div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">No tax data available</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
