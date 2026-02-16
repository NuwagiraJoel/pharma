@extends('multistore::layouts.superadmin')

@section('title')
Transfer Requests - Multi-Store Control Hub
@endsection

@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Pending Transfer Requests</h2>
        <a href="{{ route('superadmin.transfer.create') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium">
            + New Transfer
        </a>
    </div>

    @if($transfers->count() > 0)
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Transfer ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">From Store</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">To Store</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Requested By</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($transfers as $transfer)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">#{{ $transfer->id }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $transfer->fromStore->name ?? 'N/A' }}</div>
                        <div class="text-xs text-gray-500">{{ $transfer->fromStore->code ?? '' }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $transfer->toStore->name ?? 'N/A' }}</div>
                        <div class="text-xs text-gray-500">{{ $transfer->toStore->code ?? '' }}</div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm text-gray-900">{{ $transfer->items->count() }} item(s)</div>
                        <div class="text-xs text-gray-500">Total Qty: {{ $transfer->items->sum('quantity_requested') ?? $transfer->items->sum('quantity') ?? 0 }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $transfer->requester->name ?? 'N/A' }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $transfer->created_at->format('M d, Y') }}</div>
                        <div class="text-xs text-gray-500">{{ $transfer->created_at->format('h:i A') }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <a href="{{ route('superadmin.transfer.show', $transfer) }}" class="text-blue-600 hover:text-blue-900 mr-3">View</a>
                        <form action="{{ route('superadmin.transfer.approve', $transfer) }}" method="POST" class="inline mr-2">
                            @csrf
                            <button type="submit" class="text-green-600 hover:text-green-900">Approve</button>
                        </form>
                        <form action="{{ route('superadmin.transfer.reject', $transfer) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="text-red-600 hover:text-red-900">Reject</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        
        <div class="bg-gray-50 px-6 py-3 border-t border-gray-200">
            {{ $transfers->links() }}
        </div>
    </div>
    @else
    <div class="bg-white rounded-lg shadow-md p-12 text-center">
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
        </svg>
        <h3 class="mt-2 text-sm font-medium text-gray-900">No pending transfers</h3>
        <p class="mt-1 text-sm text-gray-500">All transfer requests have been processed.</p>
        <div class="mt-6">
            <a href="{{ route('superadmin.transfer.create') }}" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                + Create New Transfer
            </a>
        </div>
    </div>
    @endif
</div>
@endsection

