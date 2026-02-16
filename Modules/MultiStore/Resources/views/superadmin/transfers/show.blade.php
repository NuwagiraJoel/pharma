@extends('multistore::layouts.superadmin')

@section('title')
Transfer Details - Multi-Store Control Hub
@endsection

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Transfer Details #{{ $transfer->id }}</h2>
        <a href="{{ route('superadmin.transfer.history') }}" class="text-blue-600 hover:text-blue-800">← Back to History</a>
    </div>

    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="grid grid-cols-2 gap-6 mb-6">
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">From Store</label>
                <div class="text-lg font-semibold text-gray-900">{{ $transfer->fromStore->name ?? 'N/A' }}</div>
                <div class="text-sm text-gray-500">{{ $transfer->fromStore->code ?? '' }}</div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">To Store</label>
                <div class="text-lg font-semibold text-gray-900">{{ $transfer->toStore->name ?? 'N/A' }}</div>
                <div class="text-sm text-gray-500">{{ $transfer->toStore->code ?? '' }}</div>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-6 mb-6">
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Status</label>
                @php
                    $statusColors = [
                        'pending' => 'bg-yellow-100 text-yellow-800',
                        'approved' => 'bg-blue-100 text-blue-800',
                        'rejected' => 'bg-red-100 text-red-800',
                        'received' => 'bg-green-100 text-green-800',
                        'completed' => 'bg-gray-100 text-gray-800',
                    ];
                    $color = $statusColors[$transfer->status] ?? 'bg-gray-100 text-gray-800';
                @endphp
                <span class="px-3 py-1 text-sm font-semibold rounded-full {{ $color }}">
                    {{ ucfirst($transfer->status) }}
                </span>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Requested By</label>
                <div class="text-sm text-gray-900">{{ $transfer->requester->name ?? 'N/A' }}</div>
                <div class="text-xs text-gray-500">{{ $transfer->created_at->format('M d, Y h:i A') }}</div>
            </div>
            @if($transfer->approver)
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Approved By</label>
                <div class="text-sm text-gray-900">{{ $transfer->approver->name ?? 'N/A' }}</div>
                <div class="text-xs text-gray-500">{{ $transfer->approved_at ? \Carbon\Carbon::parse($transfer->approved_at)->format('M d, Y h:i A') : '' }}</div>
            </div>
            @endif
        </div>

        @if($transfer->notes)
        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-500 mb-1">Notes</label>
            <div class="text-sm text-gray-900 bg-gray-50 p-3 rounded-md">{{ $transfer->notes }}</div>
        </div>
        @endif

        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-500 mb-3">Transfer Items</label>
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Quantity</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($transfer->items as $item)
                    <tr>
                        <td class="px-4 py-3 text-sm text-gray-900">{{ $item->product->name ?? 'N/A' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-900 text-right">{{ $item->quantity_requested ?? $item->quantity ?? 0 }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="2" class="px-4 py-3 text-sm text-gray-500 text-center">No items found</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transfer->status === 'pending')
        <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
            <form action="{{ route('superadmin.transfer.reject', $transfer) }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-md">
                    Reject Transfer
                </button>
            </form>
            <form action="{{ route('superadmin.transfer.approve', $transfer) }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-md">
                    Approve Transfer
                </button>
            </form>
        </div>
        @elseif($transfer->status === 'approved')
        <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
            <form action="{{ route('superadmin.transfer.receive', $transfer) }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md">
                    Mark as Received
                </button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection

