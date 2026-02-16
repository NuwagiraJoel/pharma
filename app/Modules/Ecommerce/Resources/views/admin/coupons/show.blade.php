<x-app-layout>
    <x-slot name="header">
        {{ __('Coupon Usage Statistics') }}
    </x-slot>

    <div class="space-y-6">
        <a href="{{ route('admin.ecommerce.coupons.index') }}" class="text-blue-600 hover:underline dark:text-blue-400">
            ← Back to Coupons
        </a>

        <!-- Coupon Details -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $coupon->name }}</h2>
                    <p class="text-gray-600 dark:text-gray-400 font-mono text-lg mt-1">{{ $coupon->code }}</p>
                </div>
                <div class="text-right">
                    @if($coupon->isValid())
                    <span class="px-3 py-1 bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 rounded-full text-sm font-semibold">Active</span>
                    @else
                    <span class="px-3 py-1 bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200 rounded-full text-sm font-semibold">Inactive</span>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4">
                    <p class="text-sm text-gray-600 dark:text-gray-400">Discount Type</p>
                    <p class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ ucfirst($coupon->type) }}
                        @if($coupon->type === 'percentage')
                            ({{ $coupon->value }}%)
                        @else
                            ({{ \App\Helpers\CurrencyHelper::getSymbol(\App\Models\Setting::get('currency', 'USD')) }}{{ number_format($coupon->value, 2) }})
                        @endif
                    </p>
                </div>

                <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4">
                    <p class="text-sm text-gray-600 dark:text-gray-400">Usage</p>
                    <p class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }}
                    </p>
                </div>

                <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4">
                    <p class="text-sm text-gray-600 dark:text-gray-400">Total Discount Given</p>
                    <p class="text-lg font-semibold text-green-600 dark:text-green-400">
                        {{ \App\Helpers\CurrencyHelper::getSymbol(\App\Models\Setting::get('currency', 'USD')) }}{{ number_format($usages->sum('discount_amount'), 2) }}
                    </p>
                </div>
            </div>

            <div class="mt-6 flex gap-4">
                <a href="{{ route('admin.ecommerce.coupons.edit', $coupon) }}" 
                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <i class="fas fa-edit mr-2"></i>Edit Coupon
                </a>
            </div>
        </div>

        <!-- Usage History -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Usage History</h3>
            </div>

            @if($usages->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Order #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Customer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Order Total</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Discount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($usages as $usage)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="{{ route('admin.ecommerce.orders.show', $usage->order_id) }}" 
                                    class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300 font-mono">
                                    {{ $usage->order->order_number ?? 'N/A' }}
                                </a>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900 dark:text-white">{{ $usage->customer_email }}</div>
                                @if($usage->user)
                                <div class="text-xs text-gray-500 dark:text-gray-400">Registered User</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                {{ \App\Helpers\CurrencyHelper::getSymbol(\App\Models\Setting::get('currency', 'USD')) }}{{ number_format($usage->order_total, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-green-600 dark:text-green-400">
                                -{{ \App\Helpers\CurrencyHelper::getSymbol(\App\Models\Setting::get('currency', 'USD')) }}{{ number_format($usage->discount_amount, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $usage->created_at->format('M d, Y H:i') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <a href="{{ route('admin.ecommerce.orders.show', $usage->order_id) }}" 
                                    class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $usages->links() }}
            </div>
            @else
            <div class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                <i class="fas fa-inbox text-4xl mb-4"></i>
                <p>No usage history found for this coupon.</p>
            </div>
            @endif
        </div>
    </div>
</x-app-layout>

