<x-app-layout>
    <x-slot name="header">
        {{ __('Shipping Rules') }}
    </x-slot>

    @php
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol(\App\Models\Setting::get('currency', 'USD'));
    @endphp

    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold mb-4">Add New Shipping Rule</h3>
            <form method="POST" action="{{ route('admin.ecommerce.shipping.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Name</label>
                        <input type="text" name="name" required class="w-full rounded-md border-gray-300 dark:border-gray-700">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Zone</label>
                        <input type="text" name="zone" required class="w-full rounded-md border-gray-300 dark:border-gray-700">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Base Cost ({{ $currencySymbol }})</label>
                        <input type="number" name="base_cost" step="0.01" required class="w-full rounded-md border-gray-300 dark:border-gray-700">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Free Shipping Threshold ({{ $currencySymbol }})</label>
                        <input type="number" name="free_shipping_threshold" step="0.01" class="w-full rounded-md border-gray-300 dark:border-gray-700">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Estimated Days</label>
                        <input type="number" name="estimated_days" required class="w-full rounded-md border-gray-300 dark:border-gray-700">
                    </div>
                    <div class="flex items-center">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300">
                        <label class="ml-2 text-sm">Active</label>
                    </div>
                </div>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">Add Rule</button>
            </form>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Zone</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Base Cost</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Free Shipping</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse($rules as $rule)
                        <tr>
                            <td class="px-6 py-4 text-sm">{{ $rule->name }}</td>
                            <td class="px-6 py-4 text-sm">{{ $rule->zone }}</td>
                            <td class="px-6 py-4 text-sm">{{ $currencySymbol }}{{ number_format($rule->base_cost, 2) }}</td>
                            <td class="px-6 py-4 text-sm">{{ $rule->free_shipping_threshold ? $currencySymbol . number_format($rule->free_shipping_threshold, 2) : 'N/A' }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded-full {{ $rule->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">{{ $rule->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="#" class="text-blue-600 hover:text-blue-900">Edit</a>
                                <form method="POST" action="{{ route('admin.ecommerce.shipping.destroy', $rule) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900 ml-2" onclick="return confirm('Are you sure?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No shipping rules found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
