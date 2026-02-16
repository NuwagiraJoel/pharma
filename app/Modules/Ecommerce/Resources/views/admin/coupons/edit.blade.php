<x-app-layout>
    <x-slot name="header">
        {{ __('Edit Coupon') }}
    </x-slot>

    <div class="space-y-6">
        <a href="{{ route('admin.ecommerce.coupons.index') }}" class="text-blue-600 hover:underline dark:text-blue-400">
            ← Back to Coupons
        </a>

        <form method="POST" action="{{ route('admin.ecommerce.coupons.update', $coupon) }}" 
            class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            @csrf
            @method('PUT')

            <div class="space-y-6">
                <!-- Basic Information -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Basic Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Coupon Code *</label>
                            <input type="text" name="code" value="{{ old('code', $coupon->code) }}" required 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white uppercase"
                                placeholder="SAVE20">
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Will be converted to uppercase automatically</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Coupon Name *</label>
                            <input type="text" name="name" value="{{ old('name', $coupon->name) }}" required 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white"
                                placeholder="20% Off Sale">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                            <textarea name="description" rows="3" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">{{ old('description', $coupon->description) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Discount Settings -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Discount Settings</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Discount Type *</label>
                            <select name="type" id="discount_type" required 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                <option value="fixed" {{ old('type', $coupon->type) == 'fixed' ? 'selected' : '' }}>Fixed Amount</option>
                                <option value="percentage" {{ old('type', $coupon->type) == 'percentage' ? 'selected' : '' }}>Percentage</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Discount Value *</label>
                            <div class="flex items-center">
                                <input type="number" name="value" value="{{ old('value', $coupon->value) }}" step="0.01" min="0" required 
                                    class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white"
                                    placeholder="20">
                                <span id="value_suffix" class="ml-2 text-gray-600 dark:text-gray-400">
                                    {{ old('type', $coupon->type) == 'percentage' ? '%' : \App\Helpers\CurrencyHelper::getSymbol(\App\Models\Setting::get('currency', 'USD')) }}
                                </span>
                            </div>
                        </div>

                        <div id="max_discount_field" style="display: {{ old('type', $coupon->type) == 'percentage' ? 'block' : 'none' }};">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Maximum Discount</label>
                            <input type="number" name="maximum_discount" value="{{ old('maximum_discount', $coupon->maximum_discount) }}" step="0.01" min="0" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white"
                                placeholder="100">
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Maximum discount amount for percentage coupons</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Minimum Purchase</label>
                            <input type="number" name="minimum_purchase" value="{{ old('minimum_purchase', $coupon->minimum_purchase) }}" step="0.01" min="0" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white"
                                placeholder="0">
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Minimum order amount to use this coupon</p>
                        </div>
                    </div>
                </div>

                <!-- Usage Limits -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Usage Limits</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Total Usage Limit</label>
                            <input type="number" name="usage_limit" value="{{ old('usage_limit', $coupon->usage_limit) }}" min="1" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white"
                                placeholder="Leave empty for unlimited">
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Current usage: <strong>{{ $coupon->used_count }}</strong> / {{ $coupon->usage_limit ?? '∞' }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Per Customer Limit</label>
                            <input type="number" name="per_customer_limit" value="{{ old('per_customer_limit', $coupon->per_customer_limit) }}" min="1" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white"
                                placeholder="Leave empty for unlimited">
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Maximum times a single customer can use this coupon</p>
                        </div>
                    </div>
                </div>

                <!-- Applicability -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Applicability</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Applicable To *</label>
                            <select name="applicable_to" id="applicable_to" required 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                <option value="all" {{ old('applicable_to', $coupon->applicable_to) == 'all' ? 'selected' : '' }}>All Products</option>
                                <option value="category" {{ old('applicable_to', $coupon->applicable_to) == 'category' ? 'selected' : '' }}>Specific Category</option>
                                <option value="product" {{ old('applicable_to', $coupon->applicable_to) == 'product' ? 'selected' : '' }}>Specific Products</option>
                            </select>
                        </div>

                        <div id="category_field" style="display: {{ old('applicable_to', $coupon->applicable_to) == 'category' ? 'block' : 'none' }};">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category</label>
                            <select name="category_id" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                <option value="">Select Category</option>
                                @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $coupon->category_id) == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div id="product_field" style="display: {{ old('applicable_to', $coupon->applicable_to) == 'product' ? 'block' : 'none' }};">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Products</label>
                            <select name="product_ids[]" multiple size="10" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                @foreach($products as $product)
                                <option value="{{ $product->id }}" {{ in_array($product->id, old('product_ids', $coupon->product_ids ?? [])) ? 'selected' : '' }}>
                                    {{ $product->name }} ({{ $product->sku }})
                                </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Hold Ctrl/Cmd to select multiple products</p>
                        </div>
                    </div>
                </div>

                <!-- Validity Period -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Validity Period</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Start Date</label>
                            <input type="datetime-local" name="start_date" 
                                value="{{ old('start_date', $coupon->start_date ? $coupon->start_date->format('Y-m-d\TH:i') : '') }}" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Leave empty to start immediately</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">End Date</label>
                            <input type="datetime-local" name="end_date" 
                                value="{{ old('end_date', $coupon->end_date ? $coupon->end_date->format('Y-m-d\TH:i') : '') }}" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Leave empty for no expiry</p>
                        </div>
                    </div>
                </div>

                <!-- Status -->
                <div class="flex items-center">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $coupon->is_active) ? 'checked' : '' }} 
                        class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 dark:text-indigo-400">
                    <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Active</label>
                </div>

                <!-- Actions -->
                <div class="flex gap-4">
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        Update Coupon
                    </button>
                    <a href="{{ route('admin.ecommerce.coupons.index') }}" 
                        class="px-6 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">
                        Cancel
                    </a>
                </div>
            </div>
        </form>
    </div>

    <script>
        // Toggle maximum discount field based on discount type
        document.getElementById('discount_type').addEventListener('change', function() {
            const maxDiscountField = document.getElementById('max_discount_field');
            const valueSuffix = document.getElementById('value_suffix');
            
            if (this.value === 'percentage') {
                maxDiscountField.style.display = 'block';
                valueSuffix.textContent = '%';
            } else {
                maxDiscountField.style.display = 'none';
                valueSuffix.textContent = '{{ \App\Helpers\CurrencyHelper::getSymbol(\App\Models\Setting::get("currency", "USD")) }}';
            }
        });

        // Toggle category/product fields based on applicability
        document.getElementById('applicable_to').addEventListener('change', function() {
            const categoryField = document.getElementById('category_field');
            const productField = document.getElementById('product_field');
            
            if (this.value === 'category') {
                categoryField.style.display = 'block';
                productField.style.display = 'none';
            } else if (this.value === 'product') {
                categoryField.style.display = 'none';
                productField.style.display = 'block';
            } else {
                categoryField.style.display = 'none';
                productField.style.display = 'none';
            }
        });
    </script>
</x-app-layout>

