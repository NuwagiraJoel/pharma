<x-app-layout>
    <x-slot name="header">
        {{ __('Edit eCommerce Product') }}
    </x-slot>

    <div class="space-y-6">
        <form method="POST" action="{{ route('admin.ecommerce.products.update', $product) }}" enctype="multipart/form-data" class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Product Name</label>
                    <input type="text" value="{{ $product->name }}" disabled class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Product Category
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2 font-normal">(Change category for storefront organization)</span>
                    </label>
                    <select name="category_id" 
                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">-- Select Category --</option>
                        @foreach($categories as $category)
                        <option value="{{ $category->id }}" 
                            {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                        @endforeach
                    </select>
                    @if($product->category)
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Current: <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $product->category->name }}</span>
                    </p>
                    @else
                    <p class="mt-1 text-xs text-yellow-600 dark:text-yellow-400">
                        <i class="fas fa-exclamation-triangle mr-1"></i>No category assigned. Please select a category.
                    </p>
                    @endif
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Product Image</label>
                    @if($ecommerceProduct->image)
                    <div class="mt-2 mb-4">
                        <img src="{{ \App\Helpers\AssetHelper::safeImage($ecommerceProduct->image) }}" alt="{{ $product->name }}" class="w-32 h-32 object-cover rounded">
                    </div>
                    @endif
                    <input type="file" name="image" accept="image/*" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900">
                    <p class="mt-1 text-sm text-gray-500">Upload a product image for the storefront</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Rich Text Description</label>
                    <textarea name="description" rows="6" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $ecommerceProduct->description) }}</textarea>
                    <p class="mt-1 text-sm text-gray-500">Add a detailed description for the product</p>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="is_featured" id="is_featured" value="1" {{ old('is_featured', $ecommerceProduct->is_featured) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <label for="is_featured" class="ml-2 text-sm text-gray-700 dark:text-gray-300">Featured Product</label>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $ecommerceProduct->is_active ?? true) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <label for="is_active" class="ml-2 text-sm text-gray-700 dark:text-gray-300">Active on Storefront</label>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Sort Order</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $ecommerceProduct->sort_order ?? 0) }}" min="0" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900">
                </div>

                <div class="flex gap-4">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Save Changes</button>
                    <a href="{{ route('admin.ecommerce.products.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>

