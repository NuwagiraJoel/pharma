<x-app-layout>
    <x-slot name="header">
        {{ __('Sales Return') }} - {{ $sale->invoice_no }}
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    @if (session('error'))
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        {{ session('error') }}
                    </div>
                    @endif

                    <!-- Sale Info -->
                    <div class="mb-6 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <span class="text-sm text-gray-600 dark:text-gray-400">Invoice No:</span>
                                <p class="font-semibold">{{ $sale->invoice_no }}</p>
                            </div>
                            <div>
                                <span class="text-sm text-gray-600 dark:text-gray-400">Customer:</span>
                                <p class="font-semibold">{{ $sale->customer->name ?? 'Walking Customer' }}</p>
                            </div>
                            <div>
                                <span class="text-sm text-gray-600 dark:text-gray-400">Sale Date:</span>
                                <p class="font-semibold">{{ $sale->created_at->format('M d, Y') }}</p>
                            </div>
                            <div>
                                <span class="text-sm text-gray-600 dark:text-gray-400">Grand Total:</span>
                                <p class="font-semibold">{{ $currencySymbol }}{{ number_format($sale->grand_total, 2) }}</p>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('admin.pos.sales-return.store', $sale) }}" method="POST" id="returnForm">
                        @csrf

                        <!-- Return Items -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold mb-4">Select Items to Return</h3>

                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead class="bg-gray-50 dark:bg-gray-900">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                <input type="checkbox" id="selectAll" onchange="toggleAllItems()">
                                            </th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Batch No</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sold Qty</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Already Returned</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Selling Price</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Return Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody id="itemsBody" class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                        @foreach($sale->items as $index => $item)
                                        @php
                                            $availableQty = $item->quantity - ($item->refunded_quantity ?? 0);
                                        @endphp
                                        @if($availableQty > 0)
                                        <tr class="item-row">
                                            <td class="px-4 py-3">
                                                <input type="checkbox" class="item-checkbox" 
                                                    onchange="toggleItemRow(this, {{ $index }})"
                                                    data-item-id="{{ $item->id }}">
                                            </td>
                                            <td class="px-4 py-3 text-sm">
                                                {{ $item->product->name }}
                                                @if($item->product->strength)
                                                ({{ $item->product->strength }})
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-sm">{{ $item->batch->batch_no ?? 'N/A' }}</td>
                                            <td class="px-4 py-3 text-sm">{{ $item->quantity }}</td>
                                            <td class="px-4 py-3 text-sm">{{ $item->refunded_quantity ?? 0 }}</td>
                                            <td class="px-4 py-3 text-sm">{{ $currencySymbol }}{{ number_format($item->price, 2) }}</td>
                                            <td class="px-4 py-3">
                                                <input type="number" 
                                                    name="items[{{ $index }}][quantity]" 
                                                    id="qty_{{ $index }}"
                                                    min="1" 
                                                    max="{{ $availableQty }}" 
                                                    value="0"
                                                    class="return-qty w-20 rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600"
                                                    disabled
                                                    onchange="calculateReturnTotal()">
                                                <input type="hidden" name="items[{{ $index }}][item_id]" value="{{ $item->id }}">
                                            </td>
                                        </tr>
                                        @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Return Summary -->
                        <div class="mb-6 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                            <div class="flex justify-between items-center">
                                <span class="font-semibold">Total Return Amount:</span>
                                <span id="returnTotal" class="text-xl font-bold text-red-600">{{ $currencySymbol }}0.00</span>
                            </div>
                        </div>

                        <!-- Return Note -->
                        <div class="mb-6">
                            <label for="return_note" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Return Note (Optional)
                            </label>
                            <textarea name="return_note" id="return_note" rows="3"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600"
                                placeholder="Reason for return...">{{ old('return_note') }}</textarea>
                        </div>

                        <!-- Form Actions -->
                        <div class="flex items-center justify-end gap-3">
                            <a href="{{ route('admin.pos.sales-return.index') }}"
                                class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                                Cancel
                            </a>
                            <button type="submit"
                                class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
                                Process Return
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const saleItems = @json($saleItems);

        function toggleAllItems() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.item-checkbox');
            checkboxes.forEach((checkbox, index) => {
                checkbox.checked = selectAll.checked;
                toggleItemRow(checkbox, index);
            });
        }

        function toggleItemRow(checkbox, index) {
            const qtyInput = document.getElementById('qty_' + index);
            if (!qtyInput) return;
            
            if (checkbox.checked) {
                qtyInput.disabled = false;
                qtyInput.focus();
                // Set default to 1 for partial returns, user can edit to any value up to max
                if (qtyInput.value == 0 || qtyInput.value == '') {
                    qtyInput.value = 1;
                }
            } else {
                qtyInput.disabled = true;
                qtyInput.value = 0;
            }
            calculateReturnTotal();
        }

        function calculateReturnTotal() {
            let total = 0;
            document.querySelectorAll('.return-qty').forEach((input, index) => {
                if (!input.disabled) {
                    const qty = parseInt(input.value) || 0;
                    if (qty > 0 && saleItems[index]) {
                        const price = saleItems[index].price;
                        total += qty * price;
                    }
                }
            });
            document.getElementById('returnTotal').textContent = '{{ $currencySymbol }}' + total.toFixed(2);
        }

        // Validate quantity inputs on change
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.return-qty').forEach((input, index) => {
                input.addEventListener('input', function() {
                    const max = parseInt(this.getAttribute('max')) || 0;
                    const value = parseInt(this.value) || 0;
                    
                    if (value > max) {
                        this.value = max;
                        alert('Return quantity cannot exceed available quantity: ' + max);
                    } else if (value < 1 && this.value !== '') {
                        this.value = 1;
                    }
                    calculateReturnTotal();
                });

                input.addEventListener('blur', function() {
                    const value = parseInt(this.value) || 0;
                    if (value < 1 && !this.disabled) {
                        this.value = 1;
                        calculateReturnTotal();
                    }
                });
            });
        });

        // Validate form before submit
        document.getElementById('returnForm').addEventListener('submit', function(e) {
            let hasSelectedItem = false;
            let hasValidQuantity = false;
            let selectedItems = [];
            
            // First, collect all valid items
            document.querySelectorAll('.item-checkbox').forEach((checkbox, index) => {
                if (checkbox.checked) {
                    const qtyInput = document.getElementById('qty_' + index);
                    const qty = parseInt(qtyInput?.value) || 0;
                    
                    if (qty > 0) {
                        hasSelectedItem = true;
                        hasValidQuantity = true;
                        selectedItems.push({
                            item_id: checkbox.dataset.itemId,
                            quantity: qty,
                            index: index
                        });
                    } else {
                        // Uncheck if no valid quantity
                        checkbox.checked = false;
                        if (qtyInput) {
                            qtyInput.disabled = true;
                            qtyInput.value = 0;
                        }
                    }
                }
            });

            if (!hasSelectedItem || !hasValidQuantity) {
                e.preventDefault();
                alert('Please select at least one item and enter a valid return quantity (at least 1) for selected items.');
                return false;
            }
            
            // Now enable all selected inputs and ensure unselected ones are disabled with 0
            document.querySelectorAll('.return-qty').forEach((input, index) => {
                const isSelected = selectedItems.some(item => item.index === index);
                
                if (isSelected) {
                    input.disabled = false; // Enable so it's submitted
                    // Ensure value is set
                    if (!input.value || parseInt(input.value) <= 0) {
                        input.value = 1;
                    }
                } else {
                    // For unselected items, keep them disabled but ensure they have 0 value
                    input.disabled = true;
                    input.value = 0;
                }
            });
            
        });
    </script>
</x-app-layout>


