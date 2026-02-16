@extends('multistore::layouts.superadmin')

@section('title')
Global Search - Multi-Store Control Hub
@endsection

@section('content')
@php
    $currency = \App\Models\Setting::get('currency', 'USD');
    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
@endphp

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Global Search</h2>
    </div>

    @if($query)
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
        <p class="text-sm text-blue-800">
            Search results for: <strong>"{{ $query }}"</strong>
        </p>
    </div>
    @endif

    <!-- Stores Results -->
    @if($results['stores']->count() > 0)
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Stores ({{ $results['stores']->count() }})</h3>
        </div>
        <div class="divide-y divide-gray-200">
            @foreach($results['stores'] as $store)
            <div class="p-4 hover:bg-gray-50">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium text-gray-900">{{ $store->name }}</div>
                        <div class="text-xs text-gray-500 mt-1">
                            Code: {{ $store->code }} | 
                            {{ $store->address ?? 'No address' }}
                        </div>
                    </div>
                    <a href="{{ route('superadmin.stores.settings', $store) }}" 
                        class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded text-xs">
                        View
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Users Results -->
    @if($results['users']->count() > 0)
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Staff/Users ({{ $results['users']->count() }})</h3>
        </div>
        <div class="divide-y divide-gray-200">
            @foreach($results['users'] as $user)
            <div class="p-4 hover:bg-gray-50">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium text-gray-900">{{ $user->name }}</div>
                        <div class="text-xs text-gray-500 mt-1">{{ $user->email }}</div>
                    </div>
                    <a href="{{ route('superadmin.users.edit', $user) }}" 
                        class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded text-xs">
                        View
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Transactions Results -->
    @if($results['transactions']->count() > 0)
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Transactions ({{ $results['transactions']->count() }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Invoice</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Store</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($results['transactions'] as $transaction)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            {{ $transaction->invoice_no }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $transaction->customer_name ?? 'Walk-in' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $transaction->store ? $transaction->store->name : 'Main PMS' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 text-right">
                            {{ $currencySymbol }}{{ number_format($transaction->grand_total, 2) }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $transaction->created_at->format('M d, Y') }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @if(!$query)
    <div class="bg-white rounded-lg shadow-md p-12 text-center">
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
        </svg>
        <h3 class="mt-2 text-sm font-medium text-gray-900">Search across the network</h3>
        <p class="mt-1 text-sm text-gray-500">Enter a search term in the header to find stores, staff, or transactions.</p>
    </div>
    @elseif($results['stores']->count() === 0 && $results['users']->count() === 0 && $results['transactions']->count() === 0)
    <div class="bg-white rounded-lg shadow-md p-12 text-center">
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <h3 class="mt-2 text-sm font-medium text-gray-900">No results found</h3>
        <p class="mt-1 text-sm text-gray-500">Try a different search term or check your spelling.</p>
    </div>
    @endif
</div>
@endsection

