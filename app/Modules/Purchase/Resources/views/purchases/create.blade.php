<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Create New Purchase Order') }}
        </h2>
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

                    <form action="{{ route('admin.purchase.store') }}" method="POST" id="purchaseForm">
                        @csrf

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                            <div>
                                <label for="vendor_id"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Vendor *
                                </label>
                                <select name="vendor_id" id="vendor_id" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                    <option value="">Select Vendor</option>
                                    @foreach ($vendors as $vendor)
                                    <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
                                    @endforeach
                                </select>
                                @error('vendor_id')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="purchase_date"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Purchase Date *
                                </label>
                                <input type="date" name="purchase_date" id="purchase_date"
                                    value="{{ old('purchase_date', date('Y-m-d')) }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                @error('purchase_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="due_date"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Due Date
                                </label>
                                <input type="date" name="due_date" id="due_date" value="{{ old('due_date') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            </div>

                            <div>
                                <label for="payment_method"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Payment Method (Vendor)
                                </label>
                                <select name="payment_method" id="payment_method"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                    <option value="">Select Method</option>
                                    <option value="cash">Cash</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="credit">Credit</option>
                                </select>
                            </div>

                            <div>
                                <label for="store_payment_method"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Payment From Cash Store
                                </label>
                                <select name="store_payment_method" id="store_payment_method"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                    <option value="">Select Method (Optional)</option>
                                    @foreach($paymentMethods as $method)
                                        <option value="{{ $method->cash_store_method }}">{{ $method->name }} ({{ $method->type }})</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">If selected, payment will be deducted from Cash Store balance</p>
                            </div>
                        </div>

                        <!-- Purchase Items -->
                        <div class="mb-6">
                            <div class="flex justify-between items-center mb-4">
                                <h3 class="text-lg font-semibold">Purchase Items</h3>
                                <button type="button" onclick="addItemRow()"
                                    class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded text-sm">
                                    + Add Item
                                </button>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700" id="itemsTable">
                                    <thead class="bg-gray-50 dark:bg-gray-700">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                Product
                                            </th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                Batch
                                                No</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                Expiry
                                                Date</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                Qty
                                            </th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                Purchase
                                                Price</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                Total
                                            </th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                Action
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody id="itemsBody">
                                        <!-- Items will be added here dynamically -->
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Totals -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                            <div>
                                <label for="tax_percent"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Tax (%)
                                </label>
                                <input type="number" name="tax_percent" id="tax_percent" step="0.01" min="0" max="100"
                                    value="{{ old('tax_percent', 0) }}" onchange="calculateTotals()"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            </div>

                            <div>
                                <label for="discount_amount"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Discount Amount
                                </label>
                                <input type="number" name="discount_amount" id="discount_amount" step="0.01" min="0"
                                    value="{{ old('discount_amount', 0) }}" onchange="calculateTotals()"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            </div>
                        </div>

                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded mb-6">
                            <div class="flex justify-between mb-2">
                                <span class="font-semibold">Subtotal:</span>
                                <span id="subtotal">$0.00</span>
                            </div>
                            <div class="flex justify-between mb-2">
                                <span>Tax:</span>
                                <span id="taxAmount">$0.00</span>
                            </div>
                            <div class="flex justify-between mb-2">
                                <span>Discount:</span>
                                <span id="discountDisplay">$0.00</span>
                            </div>
                            <div class="flex justify-between text-lg font-bold border-t pt-2">
                                <span>Grand Total:</span>
                                <span id="grandTotal">$0.00</span>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Notes
                            </label>
                            <textarea name="notes" id="notes" rows="3"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('notes') }}</textarea>
                        </div>

                        <div class="flex items-center justify-end">
                            <a href="{{ route('admin.purchase.index') }}"
                                class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded mr-2">
                                Cancel
                            </a>
                            <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                Create Purchase
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const products = @json($products);
        let itemIndex = 0;

        function addItemRow() {
            const tbody = document.getElementById('itemsBody');
            const row = document.createElement('tr');
            row.className = 'item-row';
            row.innerHTML = `
                <td class="px-4 py-3">
                    <select name="items[${itemIndex}][product_id]" class="product-select searchable-select w-full rounded-md border-gray-300 shadow-sm" required onchange="updateProductInfo(this, ${itemIndex})" data-placeholder="Search products...">
                        <option value="">Select Product</option>
                        ${products.map(p => `<option value="${p.id}" data-name="${p.name}">${p.name}${p.strength ? ' (' + p.strength + ')' : ''}</option>`).join('')}
                    </select>
                </td>
                <td class="px-4 py-3">
                    <input type="text" name="items[${itemIndex}][batch_no]" required class="w-full rounded-md border-gray-300 shadow-sm" placeholder="Batch No">
                </td>
                <td class="px-4 py-3">
                    <input type="date" name="items[${itemIndex}][expiry_date]" required class="w-full rounded-md border-gray-300 shadow-sm">
                </td>
                <td class="px-4 py-3">
                    <input type="number" name="items[${itemIndex}][quantity]" required min="1" value="1" class="quantity-input w-full rounded-md border-gray-300 shadow-sm" onchange="calculateItemTotal(${itemIndex})">
                </td>
                <td class="px-4 py-3">
                    <input type="number" name="items[${itemIndex}][purchase_price]" required step="0.01" min="0" class="price-input w-full rounded-md border-gray-300 shadow-sm" onchange="calculateItemTotal(${itemIndex})">
                </td>
                <td class="px-4 py-3">
                    <span class="item-total">$0.00</span>
                </td>
                <td class="px-4 py-3">
                    <button type="button" onclick="removeItemRow(this)" class="text-red-600 hover:text-red-900">Remove</button>
                </td>
            `;
            tbody.appendChild(row);
            itemIndex++;
        }

        function removeItemRow(button) {
            button.closest('tr').remove();
            calculateTotals();
        }

        function calculateItemTotal(index) {
            const row = document.querySelectorAll('.item-row')[index];
            if (!row) return;

            const quantity = parseFloat(row.querySelector('.quantity-input')?.value || 0);
            const price = parseFloat(row.querySelector('.price-input')?.value || 0);
            const total = quantity * price;

            const totalCell = row.querySelector('.item-total');
            if (totalCell) {
                totalCell.textContent = '$' + total.toFixed(2);
            }

            calculateTotals();
        }

        function calculateTotals() {
            let subtotal = 0;

            document.querySelectorAll('.item-row').forEach(row => {
                const quantity = parseFloat(row.querySelector('.quantity-input')?.value || 0);
                const price = parseFloat(row.querySelector('.price-input')?.value || 0);
                subtotal += quantity * price;
            });

            const taxPercent = parseFloat(document.getElementById('tax_percent')?.value || 0);
            const discountAmount = parseFloat(document.getElementById('discount_amount')?.value || 0);
            const taxAmount = (subtotal * taxPercent) / 100;
            const grandTotal = (subtotal - discountAmount) + taxAmount;

            document.getElementById('subtotal').textContent = '$' + subtotal.toFixed(2);
            document.getElementById('taxAmount').textContent = '$' + taxAmount.toFixed(2);
            document.getElementById('discountDisplay').textContent = '$' + discountAmount.toFixed(2);
            document.getElementById('grandTotal').textContent = '$' + grandTotal.toFixed(2);
        }

        // Add first row on page load
        document.addEventListener('DOMContentLoaded', function () {
            addItemRow();
        });
    </script>
</x-app-layout>










