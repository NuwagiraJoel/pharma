@extends('multistore::layouts.superadmin')

@section('title')
Deleted Stores - Multi-Store Control Hub
@endsection

@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Deleted Stores</h2>
            <p class="text-sm text-gray-600 mt-1">Manage soft-deleted stores. You can restore them or permanently delete them.</p>
        </div>
        <a href="{{ route('superadmin.stores.index') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium">
            ← Back to Active Stores
        </a>
    </div>

    @if(session('success'))
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
        <span class="block sm:inline">{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
        <span class="block sm:inline">{{ session('error') }}</span>
    </div>
    @endif

    @if($stores->count() > 0)
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Address</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deleted At</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Managers</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($stores as $store)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">{{ $store->name }}</div>
                        @if($store->is_default)
                        <div class="text-xs text-blue-600">Default Store</div>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $store->code }}</div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm text-gray-500">{{ $store->address ?? 'N/A' }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $store->deleted_at->format('M d, Y h:i A') }}</div>
                        <div class="text-xs text-gray-500">{{ $store->deleted_at->diffForHumans() }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $store->users->count() }} manager(s)</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <form action="{{ route('superadmin.stores.restore', $store->id) }}" method="POST" class="inline mr-3">
                            @csrf
                            <button type="submit" class="px-3 py-1 bg-green-600 hover:bg-green-700 text-white rounded text-xs font-medium">
                                Restore
                            </button>
                        </form>
                        @if(!$store->is_default)
                        <form action="{{ route('superadmin.stores.force-delete', $store->id) }}" method="POST" class="inline" 
                              id="force-delete-form-{{ $store->id }}"
                              onsubmit="return confirmPermanentDelete(event, '{{ $store->name }}', {{ $store->id }});">
                            @csrf
                            @method('DELETE')
                            <div class="inline-block">
                                <label class="flex items-center text-xs text-gray-600 mb-1">
                                    <input type="checkbox" name="confirm_permanent_delete" value="1" 
                                           class="rounded border-gray-300 text-red-600 shadow-sm focus:border-red-500 focus:ring-red-500 mr-1"
                                           required>
                                    <span>Confirm</span>
                                </label>
                                <button type="submit" class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white rounded text-xs font-medium">
                                    Delete Permanently
                                </button>
                            </div>
                        </form>
                        @else
                        <span class="text-xs text-gray-500 italic">Cannot delete default store</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        
        <div class="bg-gray-50 px-6 py-3 border-t border-gray-200">
            {{ $stores->links() }}
        </div>
    </div>
    @else
    <div class="bg-white rounded-lg shadow-md p-12 text-center">
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
        </svg>
        <h3 class="mt-2 text-sm font-medium text-gray-900">No deleted stores</h3>
        <p class="mt-1 text-sm text-gray-500">There are no soft-deleted stores to display.</p>
        <div class="mt-6">
            <a href="{{ route('superadmin.stores.index') }}" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                ← Back to Active Stores
            </a>
        </div>
    </div>
    @endif
</div>

<script>
function confirmPermanentDelete(event, storeName, storeId) {
    const form = document.getElementById('force-delete-form-' + storeId);
    const checkbox = form.querySelector('input[name="confirm_permanent_delete"]');
    
    if (!checkbox.checked) {
        event.preventDefault();
        alert('Please check the confirmation checkbox to permanently delete this store.');
        return false;
    }
    
    return confirm('⚠️ WARNING: You are about to PERMANENTLY DELETE "' + storeName + '".\n\n' +
                   'This action will:\n' +
                   '• Remove the store from the database\n' +
                   '• Delete all related data (sales, products, purchases, etc.)\n' +
                   '• This action CANNOT be undone\n\n' +
                   'Are you absolutely sure you want to proceed?');
}
</script>
@endsection

