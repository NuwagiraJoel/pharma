<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Sales Report') }}
            </h2>
            @can('reports.export')
            <a href="{{ route('admin.reports.sales.export', request()->all()) }}"
                class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                Export Excel
            </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.reports.sales') }}" class="mb-6">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <select name="period" class="rounded-md border-gray-300 shadow-sm">
                                <option value="custom" {{ $period=='custom' ? 'selected' : '' }}>Custom Range
                                </option>
                                <option value="today" {{ $period=='today' ? 'selected' : '' }}>Today</option>
                                <option value="week" {{ $period=='week' ? 'selected' : '' }}>This Week</option>
                                <option value="month" {{ $period=='month' ? 'selected' : '' }}>This Month</option>
                                <option value="year" {{ $period=='year' ? 'selected' : '' }}>This Year</option>
                            </select>
                            <input type="date" name="date_from" value="{{ $dateFrom }}"
                                class="rounded-md border-gray-300 shadow-sm">
                            <input type="date" name="date_to" value="{{ $dateTo }}"
                                class="rounded-md border-gray-300 shadow-sm">
                            <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-white px-4 py-2 rounded">Filter</button>
                        </div>
                    </form>

                    <!-- Summary -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <div class="bg-blue-50 dark:bg-blue-900 p-4 rounded">
                            <div class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Sales</div>
                            <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">
                                {{ $summary['total_sales'] }}
                            </div>
                        </div>
                        <div class="bg-green-50 dark:bg-green-900 p-4 rounded">
                            <div class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Amount</div>
                            <div class="text-2xl font-bold text-green-600 dark:text-green-400">
                                {{ $currencySymbol }}{{ number_format($summary['total_amount'], 2) }}
                            </div>
                        </div>
                        <div class="bg-purple-50 dark:bg-purple-900 p-4 rounded">
                            <div class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Items Sold</div>
                            <div class="text-2xl font-bold text-purple-600 dark:text-purple-400">
                                {{ $summary['total_items'] }}
                            </div>
                        </div>
                    </div>

                    <!-- Sales Table -->
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Invoice
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Items
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Subtotal
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tax</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Discount
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse ($sales as $sale)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <a href="{{ route('admin.pos.invoice.show', $sale) }}"
                                            class="text-indigo-600 hover:text-indigo-900">
                                            {{ $sale->invoice_no }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        {{ $sale->created_at->format('M d, Y') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        {{ $sale->items->sum('quantity') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        {{ $currencySymbol }}{{ number_format($sale->subtotal, 2) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        {{ $currencySymbol }}{{ number_format($sale->tax_amount, 2) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        {{ $currencySymbol }}{{ number_format($sale->discount_amount, 2) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold">
                                        {{ $currencySymbol }}{{ number_format($sale->grand_total, 2) }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-4 text-center">No sales found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $sales->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

