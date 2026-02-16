<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-2xl text-gray-800 dark:text-gray-200 leading-tight">
            Due Management
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Due
                                        Amount</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($customers as $customer)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">{{ $customer->name }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">{{ $customer->phone ?? '-' }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="font-semibold text-red-600 text-lg">
                                            {{ number_format($customer->due_amount, 2) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button
                                            onclick="openPayModal({{ $customer->id }}, '{{ $customer->name }}', {{ $customer->due_amount }})"
                                            class="text-green-600 hover:text-green-900 mr-3">Pay</button>
                                        <button
                                            onclick="openAdjustModal({{ $customer->id }}, '{{ $customer->name }}', {{ $customer->due_amount }})"
                                            class="text-blue-600 hover:text-blue-900">Adjust</button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-4 text-center text-gray-500">No customers with due
                                        amounts</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">
                        {{ $customers->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pay Modal -->
    <div id="payModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Pay Due Amount</h3>
                <form id="payForm" method="POST">
                    @csrf
                    <input type="hidden" id="payCustomerId" name="customer_id">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Customer</label>
                        <input type="text" id="payCustomerName" readonly
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm bg-gray-100">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Due Amount</label>
                        <input type="text" id="payDueAmount" readonly
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm bg-gray-100">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Payment Amount *</label>
                        <input type="number" name="amount" step="0.01" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Payment Method *</label>
                        <select name="payment_method" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="mfs">MFS</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Notes</label>
                        <textarea name="notes" rows="2"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="closePayModal()"
                            class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg">Pay</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Adjust Modal -->
    <div id="adjustModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Adjust Due Amount</h3>
                <form id="adjustForm" method="POST">
                    @csrf
                    <input type="hidden" id="adjustCustomerId" name="customer_id">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Customer</label>
                        <input type="text" id="adjustCustomerName" readonly
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm bg-gray-100">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Current Due</label>
                        <input type="text" id="adjustDueAmount" readonly
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm bg-gray-100">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Adjustment Type *</label>
                        <select name="type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            <option value="increase">Increase Due</option>
                            <option value="decrease">Decrease Due</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Amount *</label>
                        <input type="number" name="amount" step="0.01" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Notes *</label>
                        <textarea name="notes" rows="2" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="closeAdjustModal()"
                            class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Adjust</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openPayModal(customerId, customerName, dueAmount) {
            document.getElementById('payCustomerId').value = customerId;
            document.getElementById('payCustomerName').value = customerName;
            document.getElementById('payDueAmount').value = parseFloat(dueAmount).toFixed(2);
            document.getElementById('payForm').action = `{{ url('/admin/customers') }}/${customerId}/pay`;
            document.getElementById('payModal').classList.remove('hidden');
        }

        function closePayModal() {
            document.getElementById('payModal').classList.add('hidden');
        }

        function openAdjustModal(customerId, customerName, dueAmount) {
            document.getElementById('adjustCustomerId').value = customerId;
            document.getElementById('adjustCustomerName').value = customerName;
            document.getElementById('adjustDueAmount').value = parseFloat(dueAmount).toFixed(2);
            document.getElementById('adjustForm').action = `{{ url('/admin/customers') }}/${customerId}/adjust`;
            document.getElementById('adjustModal').classList.remove('hidden');
        }

        function closeAdjustModal() {
            document.getElementById('adjustModal').classList.add('hidden');
        }
    </script>
</x-app-layout>

















