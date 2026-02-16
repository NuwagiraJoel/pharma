<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Cash Store Management') }}
            </h2>
            <a href="{{ route('admin.payment-methods.index') }}"
                class="bg-yellow-400 hover:bg-yellow-500 text-gray-900 font-semibold px-4 py-2 rounded-lg transition-colors">
                {{ __('Manage Payment Methods') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Balance Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                <!-- Store Cash -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-medium text-gray-600 dark:text-gray-400">Store Cash</h3>
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z">
                            </path>
                        </svg>
                    </div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $currencySymbol }}{{
                        number_format($cashStore->store_cash, 2) }}</div>
                </div>

                <!-- Bank Balance -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-medium text-gray-600 dark:text-gray-400">Bank Balance</h3>
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z">
                            </path>
                        </svg>
                    </div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $currencySymbol }}{{
                        number_format($cashStore->bank_balance, 2) }}</div>
                </div>

                <!-- MFS Balance -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-medium text-gray-600 dark:text-gray-400">MFS Balance</h3>
                        <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $currencySymbol }}{{
                        number_format($cashStore->mfs_balance, 2) }}</div>
                </div>

                <!-- Total Balance -->
                <div class="bg-gradient-to-br from-indigo-700 to-indigo-900 rounded-lg shadow-lg p-6 cash-store-gradient">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-semibold text-white text-white-important">Total Balance
                        </h3>
                        <svg class="w-6 h-6 text-white text-white-important" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z">
                            </path>
                        </svg>
                    </div>
                    <div class="text-2xl font-bold text-white text-white-important">{{ $currencySymbol
                        }}{{
                        number_format($cashStore->total_balance, 2) }}</div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-6">
                <h3 class="text-lg font-semibold mb-4">Quick Actions</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Top Up -->
                    <div class="border rounded-lg p-4">
                        <h4 class="font-semibold mb-3">Top Up Balance</h4>
                        <form id="topUpForm" onsubmit="topUpBalance(event)">
                            <div class="mb-3">
                                <label class="block text-sm font-medium mb-1">Method</label>
                                <select name="method" required
                                    class="w-full px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600">
                                    <option value="">Select Method</option>
                                    <option value="store_cash">Store Cash</option>
                                    <option value="bank">Bank</option>
                                    <option value="mfs">MFS</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="block text-sm font-medium mb-1">Amount</label>
                                <input type="number" name="amount" step="0.01" min="0.01" required
                                    class="w-full px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600">
                            </div>
                            <div class="mb-3">
                                <label class="block text-sm font-medium mb-1">Notes</label>
                                <textarea name="notes" rows="2"
                                    class="w-full px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600"></textarea>
                            </div>
                            <button type="submit"
                                class="w-full bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                                Top Up
                            </button>
                        </form>
                    </div>

                    <!-- Transfer -->
                    <div class="border rounded-lg p-4">
                        <h4 class="font-semibold mb-3">Transfer Between Methods</h4>
                        <form id="transferForm" onsubmit="transferBalance(event)">
                            <div class="mb-3">
                                <label class="block text-sm font-medium mb-1">From</label>
                                <select name="from_method" required
                                    class="w-full px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600">
                                    <option value="">Select Method</option>
                                    <option value="store_cash">Store Cash</option>
                                    <option value="bank">Bank</option>
                                    <option value="mfs">MFS</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="block text-sm font-medium mb-1">To</label>
                                <select name="to_method" required
                                    class="w-full px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600">
                                    <option value="">Select Method</option>
                                    <option value="store_cash">Store Cash</option>
                                    <option value="bank">Bank</option>
                                    <option value="mfs">MFS</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="block text-sm font-medium mb-1">Amount</label>
                                <input type="number" name="amount" step="0.01" min="0.01" required
                                    class="w-full px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600">
                            </div>
                            <div class="mb-3">
                                <label class="block text-sm font-medium mb-1">Notes</label>
                                <textarea name="notes" rows="2"
                                    class="w-full px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600"></textarea>
                            </div>
                            <button type="submit"
                                class="w-full bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                Transfer
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- History -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">Transaction History</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Method
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Balance
                                        Before</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Balance
                                        After</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Notes
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse($history as $record)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $record->created_at->format('M d,
                                        Y H:i') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span
                                            class="px-2 py-1 rounded text-xs font-medium {{ $record->type === 'add' ? 'bg-green-100 text-green-800' : ($record->type === 'deduct' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800') }}">
                                            {{ ucfirst($record->type) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">{{ ucfirst(str_replace('_', ' ',
                                        $record->method)) }}</td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-sm font-semibold {{ $record->type === 'add' ? 'text-green-600' : 'text-red-600' }}">
                                        {{ $record->type === 'add' ? '+' : '-' }}{{ $currencySymbol }}{{
                                        number_format($record->amount, 2)
                                        }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $currencySymbol }}{{
                                        number_format($record->balance_before, 2) }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold">{{ $currencySymbol
                                        }}{{
                                        number_format($record->balance_after, 2) }}</td>
                                    <td class="px-6 py-4 text-sm">{{ $record->notes }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $record->creator->name ?? 'N/A'
                                        }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-4 text-center text-gray-500">No transaction history
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">
                        {{ $history->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function topUpBalance(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);

            fetch('{{ route("admin.cash-store.top-up") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        alert('Balance topped up successfully!');
                        location.reload();
                    } else {
                        alert(data.message || 'Top up failed');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('An error occurred');
                });
        }

        function transferBalance(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);

            if (formData.get('from_method') === formData.get('to_method')) {
                alert('Cannot transfer to the same method');
                return;
            }

            fetch('{{ route("admin.cash-store.transfer") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        alert('Transfer completed successfully!');
                        location.reload();
                    } else {
                        alert(data.message || 'Transfer failed');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('An error occurred');
                });
        }
    </script>
</x-app-layout>








