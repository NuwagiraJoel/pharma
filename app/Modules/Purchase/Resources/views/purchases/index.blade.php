<x-app-layout>
    <x-slot name="header">
        {{ __('Purchase Invoices') }}
    </x-slot>

    <div class="space-y-4 sm:space-y-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <form method="GET" id="filterForm" class="flex flex-wrap gap-2 w-full sm:w-auto">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search by invoice or vendor') }}"
                    class="flex-1 sm:flex-none rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2">
                <select name="vendor_id" class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2 filter-input">
                    <option value="">All Vendors</option>
                    @foreach($vendors as $vendor)
                    <option value="{{ $vendor->id }}" {{ request('vendor_id') == $vendor->id ? 'selected' : '' }}>{{ $vendor->name }}</option>
                    @endforeach
                </select>
                <select name="payment_status" class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2 filter-input">
                    <option value="">All Status</option>
                    <option value="pending" {{ request('payment_status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="partial" {{ request('payment_status') == 'partial' ? 'selected' : '' }}>Partial</option>
                    <option value="paid" {{ request('payment_status') == 'paid' ? 'selected' : '' }}>Paid</option>
                </select>
                <input type="date" name="date_from" value="{{ request('date_from') }}"
                    class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2 filter-input">
                <input type="date" name="date_to" value="{{ request('date_to') }}"
                    class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2 filter-input">
                <button type="submit"
                    class="px-3 sm:px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700 whitespace-nowrap">{{ __('Filter') }}</button>
                @if(request()->hasAny(['search', 'vendor_id', 'payment_status', 'date_from', 'date_to']))
                <a href="{{ route('admin.purchase.index') }}"
                    class="px-3 sm:px-4 py-2 bg-gray-500 text-white text-sm rounded-md hover:bg-gray-600 whitespace-nowrap">{{ __('Clear') }}</a>
                @endif
            </form>

            @can('purchase.create')
            <a href="{{ route('admin.purchase.create') }}"
                class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-green-600 text-white text-sm rounded-md hover:bg-green-700 text-center whitespace-nowrap">
                {{ __('New Purchase') }}
            </a>
            @endcan
        </div>

        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-2 sm:px-4 py-2 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">{{ __('Invoice No') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase hidden md:table-cell">{{ __('Vendor') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase hidden lg:table-cell">{{ __('Date') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">{{ __('Total') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase hidden sm:table-cell">{{ __('Paid') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase hidden md:table-cell">{{ __('Due') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase hidden lg:table-cell">{{ __('Status') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($purchases as $purchase)
                    <tr>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm">
                            <a href="{{ route('admin.purchase.show', $purchase) }}" target="_blank" 
                                class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 hover:underline font-medium">
                                {{ $purchase->invoice_no }}
                            </a>
                            <div class="text-xs text-gray-500 dark:text-gray-400 md:hidden mt-1">{{ optional($purchase->vendor)->name ?? '-' }}</div>
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm hidden md:table-cell">
                            {{ optional($purchase->vendor)->name ?? '-' }}
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm hidden lg:table-cell">
                            {{ optional($purchase->purchase_date)->format('Y-m-d') ?? $purchase->purchase_date }}
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm text-right font-medium">
                            {{ $currencySymbol }}{{ number_format($purchase->grand_total, 2) }}
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm text-right hidden sm:table-cell">
                            {{ $currencySymbol }}{{ number_format($purchase->paid_amount ?? 0, 2) }}
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm text-right hidden md:table-cell">
                            @php
                                $dueAmount = $purchase->grand_total - ($purchase->paid_amount ?? 0);
                            @endphp
                            @if($dueAmount > 0)
                                <span class="text-red-600 dark:text-red-400 font-semibold">{{ $currencySymbol }}{{ number_format($dueAmount, 2) }}</span>
                            @else
                                <span class="text-green-600 dark:text-green-400">{{ $currencySymbol }}0.00</span>
                            @endif
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm hidden lg:table-cell">
                            <span class="px-2 py-1 rounded text-xs font-medium capitalize
                                {{ $purchase->payment_status === 'paid' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' : ($purchase->payment_status === 'partial' ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300' : 'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300') }}">
                                {{ $purchase->payment_status ?? 'pending' }}
                            </span>
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm text-right space-x-1 sm:space-x-2">
                            <a href="{{ route('admin.purchase.show', $purchase) }}"
                                class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300">{{ __('View') }}</a>
                            <a href="{{ route('admin.purchase.pdf', $purchase) }}"
                                class="text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-300 hidden sm:inline">{{ __('PDF') }}</a>
                            @if($dueAmount > 0 && auth()->user()->can('purchase.edit'))
                                <button onclick="openPaymentModal({{ $purchase->id }}, '{{ $purchase->invoice_no }}', {{ $dueAmount }})"
                                    class="text-green-600 dark:text-green-400 hover:text-green-800 dark:hover:text-green-300 font-semibold">{{ __('Pay') }}</button>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500">
                            {{ __('No purchases found.') }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                </table>
            </div>
        </div>

        <div>
            {{ $purchases->links() }}
        </div>
    </div>

    <!-- Payment Modal -->
    <div id="paymentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-md w-full p-6">
                <h3 class="text-lg font-semibold mb-4">Make Payment</h3>
                <form id="paymentForm" onsubmit="processPayment(event)">
                    <input type="hidden" id="purchase_id" name="purchase_id">
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Invoice No</label>
                        <input type="text" id="invoice_no" readonly class="w-full px-3 py-2 border rounded-md bg-gray-100 dark:bg-gray-700">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Due Amount</label>
                        <input type="text" id="due_amount" readonly class="w-full px-3 py-2 border rounded-md bg-gray-100 dark:bg-gray-700">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Payment Amount <span class="text-red-500">*</span></label>
                        <input type="number" id="payment_amount" name="amount" step="0.01" min="0.01" required
                            class="w-full px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Payment Method <span class="text-red-500">*</span></label>
                        <select name="method" id="payment_method" required
                            class="w-full px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600">
                            <option value="">Select Method</option>
                            @foreach($paymentMethods as $method)
                                <option value="{{ $method->cash_store_method }}">{{ $method->name }} ({{ $method->type }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Notes</label>
                        <textarea name="notes" rows="2"
                            class="w-full px-3 py-2 border rounded-md dark:bg-gray-700 dark:border-gray-600"></textarea>
                    </div>
                    <div class="flex justify-end space-x-2">
                        <button type="button" onclick="closePaymentModal()"
                            class="px-4 py-2 bg-gray-300 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded hover:bg-gray-400">
                            Cancel
                        </button>
                        <button type="submit"
                            class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                            Process Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openPaymentModal(purchaseId, invoiceNo, dueAmount) {
            document.getElementById('purchase_id').value = purchaseId;
            document.getElementById('invoice_no').value = invoiceNo;
            document.getElementById('due_amount').value = '{{ $currencySymbol }}' + dueAmount.toFixed(2);
            document.getElementById('payment_amount').value = dueAmount.toFixed(2);
            document.getElementById('payment_amount').max = dueAmount;
            document.getElementById('paymentModal').classList.remove('hidden');
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').classList.add('hidden');
            document.getElementById('paymentForm').reset();
        }

        function processPayment(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);
            const purchaseId = document.getElementById('purchase_id').value;

            fetch(`{{ url('admin/purchase') }}/${purchaseId}/pay`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Payment processed successfully!');
                    location.reload();
                } else {
                    alert(data.message || 'Payment failed');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while processing payment');
            });
        }

        // Close modal on outside click
        document.getElementById('paymentModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePaymentModal();
            }
        });

        // Auto-submit on filter change
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('filterForm');
            if (form) {
                const inputs = form.querySelectorAll('.filter-input');
                
                inputs.forEach(input => {
                    input.addEventListener('change', function() {
                        form.submit();
                    });
                });
            }
        });
    </script>
</x-app-layout>


