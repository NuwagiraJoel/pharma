<x-app-layout>
    <x-slot name="header">
        {{ __('Web Products') }}
    </x-slot>

    <div class="space-y-4">
        @if(session('success'))
        <div class="bg-green-50 border border-green-200 rounded-lg p-4">
            <p class="text-sm text-green-800">{{ session('success') }}</p>
        </div>
        @endif

        <!-- Search Form -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
            <form method="GET" action="{{ route('admin.ecommerce.products.index') }}" class="flex gap-4">
                <div class="flex-1">
                    <input type="text" 
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="Search by product name or SKU..." 
                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <button type="submit" 
                    class="px-6 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 font-medium">
                    <i class="fas fa-search mr-2"></i>Search
                </button>
                @if(request('search'))
                <a href="{{ route('admin.ecommerce.products.index') }}" 
                    class="px-6 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 font-medium">
                    <i class="fas fa-times mr-2"></i>Clear
                </a>
                @endif
            </form>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Product</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Stock</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">eCommerce Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse($products as $product)
                        <tr>
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    @if($product->ecommerceProduct && $product->ecommerceProduct->image)
                                    <img src="{{ \App\Helpers\AssetHelper::safeImage($product->ecommerceProduct->image) }}" alt="{{ $product->name }}" class="w-12 h-12 rounded object-cover mr-3">
                                    @else
                                    <div class="w-12 h-12 bg-gray-200 dark:bg-gray-700 rounded flex items-center justify-center mr-3">
                                        <span class="text-gray-400">📦</span>
                                    </div>
                                    @endif
                                    <div>
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $product->name }}</div>
                                        <div class="text-sm text-gray-500 dark:text-gray-400">{{ $product->sku }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900 dark:text-white">{{ \App\Helpers\CurrencyHelper::getSymbol(\App\Models\Setting::get('currency', 'USD')) }}{{ number_format($product->price, 2) }}</td>
                            <td class="px-6 py-4 text-sm text-gray-900 dark:text-white">{{ $product->stock }}</td>
                            <td class="px-6 py-4">
                                @if($product->ecommerceProduct)
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $product->ecommerceProduct->is_active ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                                    {{ $product->ecommerceProduct->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                @else
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">Not Configured</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('admin.ecommerce.products.edit', $product) }}" class="text-blue-600 hover:text-blue-900 dark:text-blue-400">Edit</a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">No products found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $products->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
