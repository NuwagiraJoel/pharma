<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Markup Management') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Apply to All Products -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">Apply Markup to All Products</h3>
                    <form method="POST" action="{{ route('admin.markup.apply-all') }}">
                        @csrf
                        <div class="flex gap-4 items-end">
                            <div class="flex-1">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Markup Percentage (%)
                                </label>
                                <input type="number" name="markup_percent" 
                                    step="0.01" min="0" max="1000" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            </div>
                            <div>
                                <label class="flex items-center">
                                    <input type="checkbox" name="recalculate_prices" value="1" checked
                                        class="rounded border-gray-300">
                                    <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">
                                        Recalculate Selling Prices
                                    </span>
                                </label>
                            </div>
                            <button type="submit" 
                                class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                                Apply to All
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Products List -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">Products Markup</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Purchase Price</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Markup %</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Selling Price</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($products as $product)
                                <tr>
                                    <td class="px-4 py-3">{{ $product->name }}</td>
                                    <td class="px-4 py-3">{{ number_format($product->purchase_price ?? 0, 2) }}</td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('admin.markup.product.update', $product) }}" class="inline">
                                            @csrf
                                            <input type="number" name="markup_percent" 
                                                value="{{ $product->markup_percent }}" 
                                                step="0.01" min="0" max="1000" 
                                                class="w-20 rounded-md border-gray-300 shadow-sm text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                                onchange="this.form.submit()">
                                            <input type="hidden" name="recalculate_price" value="1">
                                        </form>
                                    </td>
                                    <td class="px-4 py-3">{{ number_format($product->price ?? 0, 2) }}</td>
                                    <td class="px-4 py-3">
                                        @if($product->purchase_price > 0)
                                        <form method="POST" action="{{ route('admin.markup.product.update', $product) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="markup_percent" value="{{ $product->markup_percent }}">
                                            <input type="hidden" name="recalculate_price" value="1">
                                            <button type="submit" 
                                                class="text-blue-600 hover:text-blue-900 text-sm">
                                                Recalculate Price
                                            </button>
                                        </form>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">
                        {{ $products->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
