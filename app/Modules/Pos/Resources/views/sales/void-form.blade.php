<x-app-layout>
    <x-slot name="header">
        {{ __('Void Sale') }}
    </x-slot>

    <div class="space-y-6 max-w-2xl mx-auto">
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg overflow-hidden">
            <div class="p-6">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Void Sale</h2>
                
                <div class="mb-6 p-4 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
                    <p class="text-sm font-medium text-yellow-800 dark:text-yellow-200 mb-2">
                        Warning: This action cannot be undone!
                    </p>
                    <ul class="list-disc list-inside text-sm text-yellow-700 dark:text-yellow-300 space-y-1">
                        <li>Product stock will be restored</li>
                        <li>Amount will be deducted from cash store</li>
                        <li>Sale will be marked as voided</li>
                    </ul>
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
                            <span class="text-gray-600 dark:text-gray-400">Date:</span>
                            <span class="text-gray-900 dark:text-white">{{ $sale->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Grand Total:</span>
                            <span class="font-semibold text-gray-900 dark:text-white">
                                {{ $currencySymbol ?? '৳' }}{{ number_format($sale->grand_total, 2) }}
                            </span>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.pos.sale.void', $sale) }}">
                    @csrf
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Reason for void <span class="text-red-500">*</span>
                        </label>
                        <textarea name="note" id="voidNote" rows="4" required minlength="5"
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white focus:ring-yellow-500 focus:border-yellow-500"
                            placeholder="Enter reason for voiding this sale (minimum 5 characters)...">{{ old('note') }}</textarea>
                        @error('note')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex justify-end space-x-3">
                        <a href="{{ route('admin.pos.sales.index') }}"
                            class="px-4 py-2 bg-gray-300 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-400 dark:hover:bg-gray-500">
                            Cancel
                        </a>
                        <button type="submit"
                            class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                            Void Sale
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

