<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Reports Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Quick Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Today's Sales</div>
                        <div class="mt-2 text-2xl font-bold text-gray-900 dark:text-gray-100">
                            ${{ number_format($todaySales, 2) }}
                        </div>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">This Month Sales</div>
                        <div class="mt-2 text-2xl font-bold text-gray-900 dark:text-gray-100">
                            ${{ number_format($monthSales, 2) }}
                        </div>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Low Stock Products</div>
                        <div class="mt-2 text-2xl font-bold text-red-600">{{ $lowStockProducts }}</div>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Expiring Soon (30 days)</div>
                        <div class="mt-2 text-2xl font-bold text-orange-600">{{ $expiringSoon }}</div>
                    </div>
                </div>
            </div>

            <!-- Report Links -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="text-lg font-semibold mb-4">Available Reports</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <a href="{{ route('admin.reports.sales') }}"
                            class="block p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                            <div class="font-semibold text-indigo-600 dark:text-indigo-400">Sales Report</div>
                            <div class="text-sm text-gray-500 mt-1">View sales by date range</div>
                        </a>
                        <a href="{{ route('admin.reports.purchases') }}"
                            class="block p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                            <div class="font-semibold text-indigo-600 dark:text-indigo-400">Purchase Report</div>
                            <div class="text-sm text-gray-500 mt-1">View purchase orders</div>
                        </a>
                        <a href="{{ route('admin.reports.stock.batch') }}"
                            class="block p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                            <div class="font-semibold text-indigo-600 dark:text-indigo-400">Batch Stock Report</div>
                            <div class="text-sm text-gray-500 mt-1">View batch-wise inventory</div>
                        </a>
                        <a href="{{ route('admin.reports.stock.expiry') }}"
                            class="block p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                            <div class="font-semibold text-indigo-600 dark:text-indigo-400">Expiry Report</div>
                            <div class="text-sm text-gray-500 mt-1">View expiring batches</div>
                        </a>
                        <a href="{{ route('admin.reports.stock.low') }}"
                            class="block p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                            <div class="font-semibold text-indigo-600 dark:text-indigo-400">Low Stock Report</div>
                            <div class="text-sm text-gray-500 mt-1">View low stock products</div>
                        </a>
                        <a href="{{ route('admin.reports.refunds') }}"
                            class="block p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                            <div class="font-semibold text-indigo-600 dark:text-indigo-400">Refund & Void Report</div>
                            <div class="text-sm text-gray-500 mt-1">View refunds and voids</div>
                        </a>
                        <a href="{{ route('admin.reports.vendor') }}"
                            class="block p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                            <div class="font-semibold text-indigo-600 dark:text-indigo-400">Vendor-wise Report</div>
                            <div class="text-sm text-gray-500 mt-1">View purchases by vendor</div>
                        </a>
                        <a href="{{ route('admin.reports.product') }}"
                            class="block p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                            <div class="font-semibold text-indigo-600 dark:text-indigo-400">Product-wise Report</div>
                            <div class="text-sm text-gray-500 mt-1">View sales by product</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>






















