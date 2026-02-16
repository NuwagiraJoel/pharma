<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Refund & Void Report') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.reports.refunds') }}" class="mb-6">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <select name="type" class="rounded-md border-gray-300 shadow-sm">
                                <option value="">All Types</option>
                                <option value="voided" {{ request('type')=='voided' ? 'selected' : '' }}>Voided
                                </option>
                                <option value="refunded" {{ request('type')=='refunded' ? 'selected' : '' }}>Refunded
                                </option>
                                <option value="partially_refunded" {{ request('type')=='partially_refunded' ? 'selected'
                                    : '' }}>
                                    Partially Refunded</option>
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
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <div class="bg-red-50 dark:bg-red-900 p-4 rounded">
                            <div class="text-sm font-medium text-gray-600 dark:text-gray-400">Voided Sales</div>
                            <div class="text-2xl font-bold text-red-600 dark:text-red-400">
                                {{ $summary['voided'] }}
                            </div>
                        </div>
                        <div class="bg-orange-50 dark:bg-orange-900 p-4 rounded">
                            <div class="text-sm font-medium text-gray-600 dark:text-gray-400">Refunded Sales</div>
                            <div class="text-2xl font-bold text-orange-600 dark:text-orange-400">
                                {{ $summary['refunded'] }}
                            </div>
                        </div>
                        <div class="bg-yellow-50 dark:bg-yellow-900 p-4 rounded">
                            <div class="text-sm font-medium text-gray-600 dark:text-gray-400">Partially Refunded</div>
                            <div class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">
                                {{ $summary['partially_refunded'] }}
                            </div>
                        </div>
                        <div class="bg-purple-50 dark:bg-purple-900 p-4 rounded">
                            <div class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Amount</div>
                            <div class="text-2xl font-bold text-purple-600 dark:text-purple-400">
                                ${{ number_format($summary['total_amount'], 2) }}
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Invoice
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Original
                                        Amount</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action
                                        Note</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action
                                        By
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
                                        <span
                                            class="px-2 py-1 rounded text-xs font-medium {{ $sale->status === 'voided' ? 'bg-red-100 text-red-800' : ($sale->status === 'refunded' ? 'bg-orange-100 text-orange-800' : 'bg-yellow-100 text-yellow-800') }}">
                                            {{ ucfirst(str_replace('_', ' ', $sale->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        ${{ number_format($sale->grand_total, 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        {{ $sale->action_note ?? 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        @if ($sale->action_by)
                                        {{ \App\Models\User::find($sale->action_by)->name ?? 'N/A' }}
                                        @else
                                        N/A
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center">No refunds or voids found.</td>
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






















