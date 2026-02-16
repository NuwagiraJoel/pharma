<x-app-layout>
    <x-slot name="header">
        {{ __('Void Sale Details') }}
    </x-slot>

    <div class="space-y-6 max-w-2xl mx-auto">
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg overflow-hidden">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Void Sale Details</h2>
                    <span class="px-3 py-1 text-sm font-semibold rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                        VOIDED
                    </span>
                </div>

                <div class="mb-6 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg">
                    <p class="text-sm font-medium text-red-800 dark:text-red-200">
                        This sale has been voided and cannot be modified.
                    </p>
                </div>

                <div class="mb-6">
                    <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Sale Information</h3>
                    <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Invoice No:</span>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $sale->invoice_no }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Customer:</span>
                            <span class="text-gray-900 dark:text-white">{{ $sale->customer->name ?? 'Walking Customer' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Original Date:</span>
                            <span class="text-gray-900 dark:text-white">{{ $sale->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Voided Date:</span>
                            <span class="text-gray-900 dark:text-white">{{ $sale->voided_at->format('Y-m-d H:i') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Grand Total:</span>
                            <span class="font-semibold text-gray-900 dark:text-white">
                                {{ $currencySymbol ?? '৳' }}{{ number_format($sale->grand_total, 2) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mb-6">
                    <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Void Information</h3>
                    <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 space-y-2">
                        <div>
                            <span class="text-gray-600 dark:text-gray-400">Voided By:</span>
                            <span class="ml-2 text-gray-900 dark:text-white">
                                {{ $sale->actionBy->name ?? 'Unknown' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-gray-600 dark:text-gray-400">Reason:</span>
                            <p class="mt-1 text-gray-900 dark:text-white">{{ $sale->action_note ?? 'No reason provided' }}</p>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end space-x-3">
                    <a href="{{ route('admin.pos.sales.index') }}"
                        class="px-4 py-2 bg-gray-300 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-400 dark:hover:bg-gray-500">
                        Back to Sales History
                    </a>
                    <a href="{{ route('admin.pos.invoice.show', $sale) }}"
                        class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                        View Invoice
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

