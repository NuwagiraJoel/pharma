@extends('multistore::layouts.superadmin')

@section('title')
Global Stock - Multi-Store Control Hub
@endsection

@section('content')
@php
    $currency = \App\Models\Setting::get('currency', 'USD');
    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
@endphp

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Global Stock Overview</h2>
        <div class="flex gap-3">
            <a href="{{ route('superadmin.inventory.master-catalog') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium">
                Master Catalog
            </a>
        </div>
    </div>

    <!-- Search and Filters -->
    <div class="bg-white rounded-lg shadow-md p-4">
        <form method="GET" action="{{ route('superadmin.inventory.global-stock') }}" class="flex gap-4 items-end">
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Search Products</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search by name, SKU, or barcode..." 
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div class="flex items-center">
                <input type="checkbox" name="low_stock_only" value="1" {{ $lowStockOnly ? 'checked' : '' }} 
                    id="low_stock_only" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                <label for="low_stock_only" class="ml-2 text-sm text-gray-700">Show Low Stock Only</label>
            </div>
            <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium">
                Search
            </button>
            @if($search || $lowStockOnly)
            <a href="{{ route('superadmin.inventory.global-stock') }}" class="px-6 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg font-medium">
                Clear
            </a>
            @endif
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Total Products</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $aggregatedProducts->count() }}</div>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">In Stock</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $aggregatedProducts->filter(function($p) { return $p['total_stock'] > 0 && !$p['is_low_stock']; })->count() }}</div>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Low Stock</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $aggregatedProducts->filter(function($p) { return $p['is_low_stock']; })->count() }}</div>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-red-500">
            <h3 class="text-sm font-medium text-gray-600 mb-2">Out of Stock</h3>
            <div class="text-2xl font-bold text-gray-900">{{ $aggregatedProducts->filter(function($p) { return $p['total_stock'] <= 0; })->count() }}</div>
        </div>
    </div>

    <!-- Products Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Product Stock Levels (Aggregated Across All Stores)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code/SKU</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Stores</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Stock</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Threshold</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($aggregatedProducts as $item)
                    @php
                        $product = $item['product'];
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="text-sm font-medium text-gray-900">{{ $product->name }}</div>
                            @if($product->strength)
                            <div class="text-xs text-gray-500">{{ $product->strength }} {{ $product->unit_type ?? '' }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-500">{{ $product->sku ?? 'N/A' }}</div>
                            @if($product->barcode)
                            <div class="text-xs text-gray-400">{{ $product->barcode }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-500">{{ $product->category->name ?? 'N/A' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <div class="text-sm font-medium text-gray-900">{{ $item['store_count'] }}</div>
                            <button onclick="toggleStores({{ $loop->index }})" class="text-xs text-blue-600 hover:underline">
                                View Details
                            </button>
                            <div id="stores-{{ $loop->index }}" class="hidden mt-2 text-xs text-gray-600">
                                @foreach($item['store_details'] as $storeDetail)
                                <div>{{ $storeDetail['store_name'] }}: {{ number_format($storeDetail['stock'], 0) }}</div>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-bold text-gray-900">{{ number_format($item['total_stock'], 0) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-500">{{ number_format($product->low_stock_threshold ?? 0, 0) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            @if($item['total_stock'] <= 0)
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Out of Stock</span>
                            @elseif($item['is_low_stock'])
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Low Stock</span>
                            @else
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">In Stock</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">No products found</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleStores(index) {
    const element = document.getElementById('stores-' + index);
    element.classList.toggle('hidden');
}
</script>
@endsection
