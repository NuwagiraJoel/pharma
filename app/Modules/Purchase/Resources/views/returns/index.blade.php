<x-app-layout>
    <x-slot name="header">
        {{ __('Return Purchase') }}
    </x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Return Purchase') }}
            </h2>
            <a href="{{ route('admin.purchase.index') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors text-sm">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10 19l-7-7m0 0l7-7m-7 7h18">
                    </path>
                </svg>
                {{ __('Back to Purchases') }}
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

            @if (session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="mb-6">
                        <h2 class="text-2xl font-bold mb-2">Select Purchase Invoice to Return</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Choose a purchase invoice and select items to return. Stock will be reduced and vendor balance will be adjusted.
                        </p>
                    </div>

                    <!-- Search Form -->
                    <form method="GET" id="filterForm" action="{{ route('admin.purchase.returns.index') }}" class="mb-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <input type="text" name="search" value="{{ request('search') }}" 
                                placeholder="Search by Invoice No, Vendor Name, or Date"
                                class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <input type="date" name="date_from" value="{{ request('date_from') }}"
                                class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2 filter-input">
                            <input type="date" name="date_to" value="{{ request('date_to') }}"
                                class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2 filter-input">
                        </div>
                        <div class="mt-3 flex gap-2">
                            <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">
                                {{ __('Search') }}
                            </button>
                            @if(request()->hasAny(['search', 'date_from', 'date_to']))
                            <a href="{{ route('admin.purchase.returns.index') }}"
                                class="px-4 py-2 bg-gray-500 text-white text-sm rounded-md hover:bg-gray-600">
                                {{ __('Clear') }}
                            </a>
                            @endif
                        </div>
                    </form>

                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const form = document.getElementById('filterForm');
                            const inputs = form.querySelectorAll('.filter-input');
                            
                            inputs.forEach(input => {
                                input.addEventListener('change', function() {
                                    form.submit();
                                });
                            });
                        });
                    </script>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Invoice No</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vendor</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse($purchases as $purchase)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-medium">
                                        <a href="{{ route('admin.purchase.show', $purchase) }}" target="_blank" 
                                            class="text-blue-600 hover:text-blue-800 hover:underline">
                                            {{ $purchase->invoice_no }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-3 text-sm">{{ $purchase->vendor->name }}</td>
                                    <td class="px-4 py-3 text-sm">{{ $purchase->purchase_date->format('M d, Y') }}</td>
                                    <td class="px-4 py-3 text-sm">{{ $currencySymbol }}{{ number_format($purchase->grand_total, 2) }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="px-2 py-1 text-xs rounded-full
                                            @if($purchase->payment_status === 'paid') bg-green-100 text-green-800
                                            @elseif($purchase->payment_status === 'partial') bg-yellow-100 text-yellow-800
                                            @else bg-gray-100 text-gray-800
                                            @endif">
                                            {{ ucfirst($purchase->payment_status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right">
                                        <a href="{{ route('admin.purchase.returns.create', $purchase) }}"
                                            class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-sm">
                                            Return Items
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-sm text-gray-500">
                                        No purchases available for return.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $purchases->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
