<x-app-layout>
    <x-slot name="header">
        {{ __('Sales Return History') }}
    </x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Sales Return History') }}
            </h2>
            <a href="{{ route('admin.pos.dashboard') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors text-sm">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10 19l-7-7m0 0l7-7m-7 7h18">
                    </path>
                </svg>
                {{ __('Back to POS') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="mb-6">
                        <h2 class="text-2xl font-bold mb-2">Sales Return History</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            View and re-print all sales return invoices.
                        </p>
                    </div>

                    <!-- Search Form -->
                    <form method="GET" action="{{ route('admin.pos.sales-return.history') }}" class="mb-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <input type="text" name="search" value="{{ request('search') }}" 
                                placeholder="Search by Invoice No or Customer Name"
                                class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <input type="date" name="date_from" value="{{ request('date_from') }}"
                                class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2">
                            <input type="date" name="date_to" value="{{ request('date_to') }}"
                                class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2">
                        </div>
                        <div class="mt-3 flex gap-2">
                            <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">
                                {{ __('Search') }}
                            </button>
                            @if(request()->hasAny(['search', 'date_from', 'date_to']))
                            <a href="{{ route('admin.pos.sales-return.history') }}"
                                class="px-4 py-2 bg-gray-500 text-white text-sm rounded-md hover:bg-gray-600">
                                {{ __('Clear') }}
                            </a>
                            @endif
                        </div>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Original Invoice</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Return Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Refund Amount</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse($returns as $return)
                                @php
                                    $refundedItems = $return->items->where('refunded_quantity', '>', 0);
                                    $refundTotal = $refundedItems->sum('refund_amount');
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 text-sm font-medium">
                                        <a href="{{ route('admin.pos.invoice.show', $return) }}" target="_blank" 
                                            class="text-blue-600 hover:text-blue-800 hover:underline">
                                            {{ $return->invoice_no }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-3 text-sm">{{ $return->customer->name ?? 'Walking Customer' }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        {{ $return->refunded_at ? $return->refunded_at->format('M d, Y H:i') : $return->created_at->format('M d, Y H:i') }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="px-2 py-1 text-xs rounded-full
                                            @if($return->status === 'refunded') bg-red-100 text-red-800
                                            @elseif($return->status === 'partially_refunded') bg-yellow-100 text-yellow-800
                                            @else bg-gray-100 text-gray-800
                                            @endif">
                                            {{ ucfirst(str_replace('_', ' ', $return->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm font-semibold text-red-600">
                                        {{ $currencySymbol }}{{ number_format($refundTotal, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right space-x-2">
                                        <a href="{{ route('admin.pos.invoice.refund.pdf', $return) }}" target="_blank"
                                            class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-sm">
                                            📄 PDF
                                        </a>
                                        <a href="{{ route('admin.pos.invoice.return.thermal', $return) }}" target="_blank"
                                            class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded text-sm">
                                            🖨️ Thermal
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-sm text-gray-500">
                                        No return records found.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $returns->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

