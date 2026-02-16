<x-app-layout>
    <x-slot name="header">
        {{ __('Products') }}
    </x-slot>

    <div class="space-y-4 sm:space-y-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <form method="GET" class="flex gap-2 w-full sm:w-auto">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search products') }}"
                    class="flex-1 sm:flex-none rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2">
                <button type="submit"
                    class="px-3 sm:px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700 whitespace-nowrap">{{ __('Filter') }}</button>
            </form>

            <div class="flex gap-2 w-full sm:w-auto">
                <a href="{{ route('admin.products.export') }}"
                    class="flex-1 sm:flex-none px-3 sm:px-4 py-2 bg-gray-600 text-white text-sm rounded-md hover:bg-gray-700 inline-flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="hidden sm:inline">{{ __('Download') }}</span>
                    <span class="sm:hidden">{{ __('Export') }}</span>
                </a>
                @can('products.create')
                <a href="{{ route('admin.products.create') }}"
                    class="flex-1 sm:flex-none px-3 sm:px-4 py-2 bg-green-600 text-white text-sm rounded-md hover:bg-green-700 whitespace-nowrap text-center">
                    {{ __('Add Product') }}
                </a>
                @endcan
            </div>
        </div>

        @if(session('success'))
        <div class="bg-green-50 border border-green-200 rounded-lg p-4">
            <p class="text-sm text-green-800">{{ session('success') }}</p>
        </div>
        @endif

        @if(session('error'))
        <div class="bg-red-50 border border-red-200 rounded-lg p-4">
            <p class="text-sm text-red-800">{{ session('error') }}</p>
        </div>
        @endif

        @if(session('warning'))
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
            <p class="text-sm text-yellow-800">{{ session('warning') }}</p>
        </div>
        @endif

        <form id="bulkDeleteForm" action="{{ route('admin.products.bulk-delete') }}" method="POST" onsubmit="return confirm('Are you sure you want to delete the selected products?');">
            @csrf
            @method('DELETE')
            
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-3">
                    <button type="button" id="selectAllBtn" class="px-3 py-1.5 text-sm bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 rounded-md">
                        {{ __('Select All') }}
                    </button>
                    <button type="button" id="deselectAllBtn" class="px-3 py-1.5 text-sm bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 rounded-md hidden">
                        {{ __('Deselect All') }}
                    </button>
                    <span id="selectedCount" class="text-sm text-gray-600 dark:text-gray-400 hidden">
                        <span id="count">0</span> {{ __('selected') }}
                    </span>
                </div>
                <button type="submit" id="bulkDeleteBtn" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm rounded-md hidden">
                    {{ __('Delete Selected') }}
                </button>
            </div>

        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-2 sm:px-4 py-2 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase w-12">
                            <input type="checkbox" id="selectAll" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        </th>
                        <th class="px-2 sm:px-4 py-2 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">{{ __('Name') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase hidden md:table-cell">{{ __('Category') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">{{ __('Price') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">{{ __('Stock') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase hidden lg:table-cell">{{ __('Batch Number') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase hidden lg:table-cell">{{ __('Expiry Date') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase hidden sm:table-cell">{{ __('Status') }}</th>
                        <th class="px-2 sm:px-4 py-2 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($products as $product)
                    @php
                        $earliestBatch = $product->batches->where('stock', '>', 0)->first() ?? $product->batches->first();
                        $stockStatus = 'normal';
                        $stockColor = 'text-gray-700 dark:text-gray-300';
                        $stockText = '';
                        
                        if ($product->stock <= 0) {
                            $stockStatus = 'out_of_stock';
                            $stockColor = 'text-red-600 dark:text-red-400 font-semibold';
                            $stockText = __('Out of Stock');
                        } elseif ($product->low_stock_threshold && $product->stock <= $product->low_stock_threshold) {
                            $stockStatus = 'low_stock';
                            $stockColor = 'text-orange-600 dark:text-orange-400 font-semibold';
                            $stockText = __('Low Stock');
                        }
                    @endphp
                    <tr class="{{ $stockStatus === 'out_of_stock' ? 'bg-red-50 dark:bg-red-900/10' : ($stockStatus === 'low_stock' ? 'bg-orange-50 dark:bg-orange-900/10' : '') }}">
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm">
                            <input type="checkbox" name="products[]" value="{{ $product->id }}" class="product-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm font-medium">
                            <div class="font-semibold">{{ $product->name }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 md:hidden mt-1">{{ optional($product->category)->name ?? '-' }}</div>
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm hidden md:table-cell">
                            {{ optional($product->category)->name ?? '-' }}
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm font-medium">
                            {{ $currencySymbol }}{{ number_format($product->price, 2) }}
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm">
                            <span class="{{ $stockColor }}">
                                {{ $product->stock }}
                                @if($stockText)
                                    <span class="ml-1 text-xs">({{ $stockText }})</span>
                                @endif
                            </span>
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm hidden lg:table-cell">
                            @if($product->batches->count() > 0)
                                <div class="flex flex-wrap gap-1">
                                    @foreach($product->batches->take(3) as $batch)
                                        <span class="px-2 py-1 text-xs font-medium rounded bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                            {{ $batch->batch_no }}
                                        </span>
                                    @endforeach
                                    @if($product->batches->count() > 3)
                                        <span class="px-2 py-1 text-xs text-gray-500 dark:text-gray-400">
                                            +{{ $product->batches->count() - 3 }} more
                                        </span>
                                    @endif
                                </div>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm hidden lg:table-cell">
                            @if($earliestBatch)
                                @php
                                    $expiryStatus = $earliestBatch->expiryStatus();
                                    $expiryColor = $earliestBatch->expiryColor();
                                @endphp
                                <span style="color: {{ $expiryColor }}" class="font-medium">
                                    {{ $earliestBatch->expiry_date->format('Y-m-d') }}
                                </span>
                                @if($expiryStatus === 'expired')
                                    <span class="ml-1 text-xs text-red-600 dark:text-red-400">({{ __('Expired') }})</span>
                                @elseif($expiryStatus === 'near_expiry')
                                    <span class="ml-1 text-xs text-orange-600 dark:text-orange-400">({{ __('Expiring Soon') }})</span>
                                @endif
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm hidden sm:table-cell">
                            @if($product->is_active)
                            <span class="text-green-600 dark:text-green-400">{{ __('Active') }}</span>
                            @else
                            <span class="text-gray-500 dark:text-gray-400">{{ __('Inactive') }}</span>
                            @endif
                        </td>
                        <td class="px-2 sm:px-4 py-2 text-xs sm:text-sm text-right space-x-1 sm:space-x-2">
                            @can('products.edit')
                            <a href="{{ route('admin.products.edit', $product) }}"
                                class="text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">{{ __('Edit') }}</a>
                            @endcan
                            @can('products.delete')
                            <form action="{{ route('admin.products.destroy', $product) }}" method="POST"
                                class="inline-block"
                                onsubmit="return confirm('{{ __('Are you sure you want to delete this product?') }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="text-red-600 hover:text-red-800 dark:text-red-400">{{ __('Delete') }}</button>
                            </form>
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-4 py-6 text-center text-sm text-gray-500">
                            {{ __('No products found.') }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                </table>
            </div>
        </div>
        </form>

        <div>
            {{ $products->links() }}
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectAllCheckbox = document.getElementById('selectAll');
            const selectAllBtn = document.getElementById('selectAllBtn');
            const deselectAllBtn = document.getElementById('deselectAllBtn');
            const productCheckboxes = document.querySelectorAll('.product-checkbox');
            const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
            const selectedCount = document.getElementById('selectedCount');
            const countSpan = document.getElementById('count');

            function updateSelectionUI() {
                const checked = document.querySelectorAll('.product-checkbox:checked');
                const count = checked.length;
                
                if (count > 0) {
                    bulkDeleteBtn.classList.remove('hidden');
                    selectedCount.classList.remove('hidden');
                    countSpan.textContent = count;
                    selectAllBtn.classList.add('hidden');
                    deselectAllBtn.classList.remove('hidden');
                } else {
                    bulkDeleteBtn.classList.add('hidden');
                    selectedCount.classList.add('hidden');
                    selectAllBtn.classList.remove('hidden');
                    deselectAllBtn.classList.add('hidden');
                }

                // Update select all checkbox state
                selectAllCheckbox.checked = checked.length === productCheckboxes.length && productCheckboxes.length > 0;
                selectAllCheckbox.indeterminate = checked.length > 0 && checked.length < productCheckboxes.length;
            }

            // Select All checkbox
            selectAllCheckbox.addEventListener('change', function() {
                productCheckboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                updateSelectionUI();
            });

            // Select All button
            selectAllBtn.addEventListener('click', function() {
                productCheckboxes.forEach(checkbox => {
                    checkbox.checked = true;
                });
                selectAllCheckbox.checked = true;
                updateSelectionUI();
            });

            // Deselect All button
            deselectAllBtn.addEventListener('click', function() {
                productCheckboxes.forEach(checkbox => {
                    checkbox.checked = false;
                });
                selectAllCheckbox.checked = false;
                updateSelectionUI();
            });

            // Individual checkboxes
            productCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateSelectionUI);
            });

            // Initial UI state
            updateSelectionUI();
        });
    </script>
</x-app-layout>


