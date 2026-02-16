<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Batch Stock Report') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-4">
                <a href="{{ route('dashboard') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                        </path>
                    </svg>
                    Return to Dashboard
                </a>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">📦 Batch Stock Report</h3>
                        <div class="flex gap-2">
                            <a href="{{ route('admin.pos.batch.stock.export', ['format' => 'excel']) }}"
                                class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors text-sm font-medium">
                                📊 Download Excel
                            </a>
                            <a href="{{ route('admin.pos.batch.stock.export', ['format' => 'pdf']) }}"
                                class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors text-sm font-medium">
                                📄 Download PDF
                            </a>
                        </div>
                    </div>

                    <!-- Search Form -->
                    <form method="GET" action="{{ route('admin.pos.batch.stock') }}" class="mb-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <input type="text" name="search" value="{{ request('search') }}" 
                                placeholder="Search by Product Name, Batch Number, or Expiry Status"
                                class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <select name="expiry_status" class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2">
                                <option value="">All Expiry Status</option>
                                <option value="expired" {{ request('expiry_status') == 'expired' ? 'selected' : '' }}>Expired</option>
                                <option value="near_expiry" {{ request('expiry_status') == 'near_expiry' ? 'selected' : '' }}>Near Expiry</option>
                                <option value="valid" {{ request('expiry_status') == 'valid' ? 'selected' : '' }}>Valid</option>
                            </select>
                            <div class="flex gap-2">
                                <button type="submit"
                                    class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">
                                    {{ __('Search') }}
                                </button>
                                @if(request()->hasAny(['search', 'expiry_status']))
                                <a href="{{ route('admin.pos.batch.stock') }}"
                                    class="px-4 py-2 bg-gray-500 text-white text-sm rounded-md hover:bg-gray-600">
                                    {{ __('Clear') }}
                                </a>
                                @endif
                            </div>
                        </div>
                    </form>

                    @foreach($products as $product)
                    <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 mb-4">
                        <div class="flex justify-between items-center mb-3">
                            <div>
                                <strong class="text-gray-900 dark:text-gray-100">{{ $product->name }}</strong>
                                <span class="text-sm text-gray-500 dark:text-gray-400 ml-2">
                                    Total Stock: {{ $product->stock }}
                                </span>
                                @if($product->stock > 0 && $product->batches->isEmpty())
                                    <span class="ml-2 px-2 py-1 text-xs font-semibold rounded bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                                        ⚠️ No Batch Records
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm border border-gray-200 dark:border-gray-600">
                                <thead class="bg-gray-100 dark:bg-gray-600">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-gray-700 dark:text-gray-300">Batch No</th>
                                        <th class="px-4 py-2 text-left text-gray-700 dark:text-gray-300">Expiry Date
                                        </th>
                                        <th class="px-4 py-2 text-left text-gray-700 dark:text-gray-300">Status</th>
                                        <th class="px-4 py-2 text-left text-gray-700 dark:text-gray-300">Batch Stock
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($product->batches as $batch)
                                    <tr class="border-t border-gray-200 dark:border-gray-600">
                                        <td class="px-4 py-2 text-gray-900 dark:text-gray-100">{{ $batch->batch_no }}
                                        </td>
                                        <td class="px-4 py-2 text-gray-700 dark:text-gray-300">{{
                                            $batch->expiry_date?->format('Y-m-d') }}</td>
                                        <td class="px-4 py-2">
                                            <span class="px-2 py-1 rounded text-xs font-semibold text-white"
                                                style="background: {{ $batch->expiryColor() }};">
                                                {{ $batch->expiryBadgeText() }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 text-gray-900 dark:text-gray-100 font-semibold">{{
                                            $batch->stock }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-4 text-center">
                                            @if($product->stock > 0)
                                                <div class="text-yellow-600 dark:text-yellow-400 font-medium mb-2">
                                                    ⚠️ Warning: Product has stock ({{ $product->stock }}) but no batch records
                                                </div>
                                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                                    This product needs batch information. Please create a purchase or add batch details to track expiry dates properly.
                                                </div>
                                            @else
                                                <div class="text-gray-500 dark:text-gray-400">
                                                    No batches found
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>