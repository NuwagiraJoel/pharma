<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Expiry Report') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <!-- Summary -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <div class="bg-red-50 dark:bg-red-900 p-4 rounded">
                            <div class="text-sm font-medium text-gray-600 dark:text-gray-400">Expired Batches</div>
                            <div class="text-2xl font-bold text-red-600 dark:text-red-400">
                                {{ $summary['expired'] }}
                            </div>
                        </div>
                        <div class="bg-orange-50 dark:bg-orange-900 p-4 rounded">
                            <div class="text-sm font-medium text-gray-600 dark:text-gray-400">Near Expiry ({{
                                $warningDays }} days)</div>
                            <div class="text-2xl font-bold text-orange-600 dark:text-orange-400">
                                {{ $summary['near_expiry'] }}
                            </div>
                        </div>
                        <div class="bg-yellow-50 dark:bg-yellow-900 p-4 rounded">
                            <div class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Value at Risk</div>
                            <div class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">
                                ${{ number_format($summary['total_value'], 2) }}
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.reports.stock.expiry') }}" class="mb-6">
                        <div class="flex gap-4">
                            <select name="status" class="rounded-md border-gray-300 shadow-sm">
                                <option value="">All Status</option>
                                <option value="expired" {{ request('status')=='expired' ? 'selected' : '' }}>Expired
                                </option>
                                <option value="near_expiry" {{ request('status')=='near_expiry' ? 'selected' : '' }}>
                                    Near
                                    Expiry</option>
                                <option value="valid" {{ request('status')=='valid' ? 'selected' : '' }}>Valid</option>
                            </select>
                            <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-white px-4 py-2 rounded">Filter</button>
                        </div>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Batch No
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expiry
                                        Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Days to
                                        Expiry</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Stock
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Value
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse ($batches as $batch)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        {{ $batch->product->name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold">
                                        {{ $batch->batch_no }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        {{ $batch->expiry_date->format('M d, Y') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span
                                            class="{{ $batch->daysToExpire() < 0 ? 'text-red-600 font-bold' : ($batch->daysToExpire() <= $warningDays ? 'text-orange-600 font-bold' : '') }}">
                                            {{ $batch->daysToExpire() }} days
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        {{ $batch->stock }} {{ $batch->product->unit_type }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        ${{ number_format($batch->stock * ($batch->product->purchase_price ?? 0), 2) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span class="px-2 py-1 rounded text-xs font-medium"
                                            style="background-color: {{ $batch->expiryColor() }}20; color: {{ $batch->expiryColor() }}">
                                            {{ $batch->expiryBadgeText() }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-4 text-center">No batches found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $batches->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>






















