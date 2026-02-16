<x-app-layout>
    <x-slot name="header">
        {{ __('Sales History') }}
    </x-slot>

    <div class="space-y-6">
        <form method="GET" class="flex gap-2 flex-wrap">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search by invoice or customer') }}"
                class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2">
            <input type="date" name="date_from" value="{{ request('date_from') }}"
                class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2">
            <input type="date" name="date_to" value="{{ request('date_to') }}"
                class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2">
            <button type="submit"
                class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">{{ __('Filter') }}</button>
        </form>

        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Invoice No') }}</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Customer') }}</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Date') }}</th>
                        <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500 uppercase">{{ __('Grand Total') }}</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Status') }}</th>
                        <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500 uppercase">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($sales as $sale)
                    <tr class="{{ $sale->status === 'voided' ? 'opacity-60' : '' }}">
                        <td class="px-4 py-2 text-sm">
                            <a href="{{ route('admin.pos.invoice.show', $sale) }}" target="_blank" 
                                class="text-blue-600 hover:text-blue-800 hover:underline">
                                {{ $sale->invoice_no }}
                            </a>
                        </td>
                        <td class="px-4 py-2 text-sm">
                            {{ $sale->customer->name ?? 'Walking Customer' }}
                        </td>
                        <td class="px-4 py-2 text-sm">
                            {{ optional($sale->created_at)->format('Y-m-d H:i') }}
                        </td>
                        <td class="px-4 py-2 text-sm text-right">
                            {{ $currencySymbol }} {{ number_format($sale->grand_total, 2) }}
                        </td>
                        <td class="px-4 py-2 text-sm">
                            @if($sale->status === 'voided')
                                <span class="px-2 py-1 text-xs font-semibold rounded bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                    {{ __('Voided') }}
                                </span>
                            @elseif($sale->status === 'refunded')
                                <span class="px-2 py-1 text-xs font-semibold rounded bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200">
                                    {{ __('Refunded') }}
                                </span>
                            @elseif($sale->status === 'partially_refunded')
                                <span class="px-2 py-1 text-xs font-semibold rounded bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                                    {{ __('Partially Refunded') }}
                                </span>
                            @else
                                <span class="px-2 py-1 text-xs font-semibold rounded bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                    {{ __('Completed') }}
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-2 text-sm text-right space-x-2">
                            <a href="{{ route('admin.pos.invoice.show', $sale) }}"
                                class="text-indigo-600 hover:text-indigo-800">{{ __('Invoice') }}</a>
                            <a href="{{ route('admin.pos.invoice.pdf', $sale) }}"
                                class="text-gray-600 hover:text-gray-800">{{ __('PDF') }}</a>
                            @can('pos.void')
                                @if($sale->status === 'completed')
                                    <button onclick="openVoidModal({{ $sale->id }}, '{{ $sale->invoice_no }}')"
                                        class="text-red-600 hover:text-red-800">{{ __('Void') }}</button>
                                @endif
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-sm text-gray-500">
                            {{ __('No sales found.') }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $sales->links() }}
        </div>
    </div>

    <!-- Void Sale Modal -->
    <div id="voidModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-md w-full mx-4">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">{{ __('Void Sale') }}</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                    {{ __('Are you sure you want to void this sale? This action will:') }}
                </p>
                <ul class="list-disc list-inside text-sm text-gray-600 dark:text-gray-400 mb-4 space-y-1">
                    <li>{{ __('Restore product stock') }}</li>
                    <li>{{ __('Deduct amount from cash store') }}</li>
                    <li>{{ __('Mark sale as voided (cannot be undone)') }}</li>
                </ul>
                <p class="text-sm font-semibold text-gray-900 dark:text-white mb-2">
                    {{ __('Invoice No:') }} <span id="voidInvoiceNo"></span>
                </p>
                <form id="voidForm" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            {{ __('Reason for void (minimum 5 characters)') }} <span class="text-red-500">*</span>
                        </label>
                        <textarea name="note" id="voidNote" rows="3" required minlength="5"
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                            placeholder="{{ __('Enter reason for voiding this sale...') }}"></textarea>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="closeVoidModal()"
                            class="px-4 py-2 bg-gray-300 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-400 dark:hover:bg-gray-500">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit"
                            class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                            {{ __('Void Sale') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openVoidModal(saleId, invoiceNo) {
            document.getElementById('voidInvoiceNo').textContent = invoiceNo;
            document.getElementById('voidForm').action = '{{ route("admin.pos.sale.void", ":id") }}'.replace(':id', saleId);
            document.getElementById('voidModal').classList.remove('hidden');
            document.getElementById('voidNote').focus();
        }

        function closeVoidModal() {
            document.getElementById('voidModal').classList.add('hidden');
            document.getElementById('voidForm').reset();
        }

        // Close modal on outside click
        document.getElementById('voidModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeVoidModal();
            }
        });

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeVoidModal();
            }
        });
    </script>
</x-app-layout>


