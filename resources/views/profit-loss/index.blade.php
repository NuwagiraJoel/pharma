<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Profit and Loss Report') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Period Filter -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-6">
                <form method="GET" action="{{ route('admin.profit-loss.index') }}" class="flex gap-4 items-end">
                    <div class="flex-1">
                        <label class="block text-sm font-medium mb-2">Period</label>
                        <select name="period" id="period" onchange="toggleCustomDates()"
                            class="w-full px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600">
                            <option value="today" {{ $period==='today' ? 'selected' : '' }}>Today</option>
                            <option value="yesterday" {{ $period==='yesterday' ? 'selected' : '' }}>Yesterday</option>
                            <option value="week" {{ $period==='week' ? 'selected' : '' }}>This Week</option>
                            <option value="month" {{ $period==='month' ? 'selected' : '' }}>This Month</option>
                            <option value="custom" {{ $period==='custom' ? 'selected' : '' }}>Custom Range</option>
                        </select>
                    </div>
                    <div id="customDates" class="flex gap-2 {{ $period === 'custom' ? 'show-if-custom' : 'hide-if-not-custom' }}">
                        <div>
                            <label class="block text-sm font-medium mb-2">Start Date</label>
                            <input type="date" name="start_date" value="{{ $startDate?->format('Y-m-d') }}"
                                class="px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">End Date</label>
                            <input type="date" name="end_date" value="{{ $endDate?->format('Y-m-d') }}"
                                class="px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600">
                        </div>
                    </div>
                    <button type="submit"
                        class="px-4 py-2 bg-blue-500 hover:bg-blue-700 text-white rounded">Filter</button>
                </form>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Total Revenue</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $currencySymbol }}{{
                        number_format($data['total_revenue'], 2) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Total Cost</div>
                    <div class="text-2xl font-bold text-red-600">{{ $currencySymbol }}{{
                        number_format($data['total_cost'], 2) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Gross Profit</div>
                    <div
                        class="text-2xl font-bold {{ $data['gross_profit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ $currencySymbol }}{{ number_format($data['gross_profit'], 2) }}
                    </div>
                </div>
                <div class="bg-gradient-to-br {{ $data['net_profit'] >= 0 ? 'from-green-600 to-green-700 profit-gradient-positive' : 'from-red-600 to-red-700 profit-gradient-negative' }} rounded-lg shadow-lg p-6">
                    <div class="text-sm font-semibold mb-1 text-white text-white-important">
                        Net Profit</div>
                    <div class="text-2xl font-bold text-white text-white-important">{{ $currencySymbol
                        }}{{
                        number_format($data['net_profit'], 2) }}</div>
                </div>
            </div>

            <!-- Detailed Breakdown -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">Detailed Breakdown</h3>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center py-2 border-b">
                            <span class="font-medium">Total Revenue (Sales)</span>
                            <span class="font-semibold">{{ $currencySymbol }}{{ number_format($data['total_revenue'], 2)
                                }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b">
                            <span class="font-medium">Cost of Goods Sold (Purchase Cost)</span>
                            <span class="font-semibold text-red-600">-{{ $currencySymbol }}{{
                                number_format($data['total_cost'], 2)
                                }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b">
                            <span class="font-medium">Gross Profit</span>
                            <span
                                class="font-semibold {{ $data['gross_profit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $currencySymbol }}{{ number_format($data['gross_profit'], 2) }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b">
                            <span class="text-gray-600">Discounts</span>
                            <span class="text-red-600">-{{ $currencySymbol }}{{ number_format($data['total_discount'],
                                2) }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b">
                            <span class="text-gray-600">VAT</span>
                            <span>{{ $currencySymbol }}{{ number_format($data['total_vat'], 2) }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b">
                            <span class="text-gray-600">Tax/GST</span>
                            <span>{{ $currencySymbol }}{{ number_format($data['total_tax'], 2) }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b">
                            <span class="text-gray-600">Inventory Purchases</span>
                            <span class="text-red-600">-{{ $currencySymbol }}{{
                                number_format($data['total_purchase_cost'], 2) }}</span>
                        </div>
                        <div
                            class="flex justify-between items-center py-2 pt-4 border-t-2 {{ $data['net_profit'] >= 0 ? 'bg-green-50' : 'bg-red-50' }} rounded px-3">
                            <span
                                class="text-lg font-bold {{ $data['net_profit'] >= 0 ? 'text-green-800' : 'text-red-800' }}">Net
                                Profit/Loss</span>
                            <span
                                class="text-lg font-bold {{ $data['net_profit'] >= 0 ? 'text-green-700' : 'text-red-700' }}">
                                {{ $currencySymbol }}{{ number_format($data['net_profit'], 2) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <h4 class="font-semibold mb-3">Sales Statistics</h4>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Total Sales</span>
                            <span class="font-semibold">{{ $data['sales_count'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Average Sale</span>
                            <span class="font-semibold">
                                {{ $currencySymbol }}{{ $data['sales_count'] > 0 ? number_format($data['total_revenue']
                                /
                                $data['sales_count'], 2) : '0.00' }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <h4 class="font-semibold mb-3">Purchase Statistics</h4>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Total Purchases</span>
                            <span class="font-semibold">{{ $data['purchases_count'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Purchase Cost</span>
                            <span class="font-semibold text-red-600">{{ $currencySymbol }}{{
                                number_format($data['total_purchase_cost'], 2)
                                }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleCustomDates() {
            const period = document.getElementById('period').value;
            const customDates = document.getElementById('customDates');
            customDates.style.display = period === 'custom' ? 'flex' : 'none';
        }
    </script>
</x-app-layout>


















