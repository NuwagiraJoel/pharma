@extends('multistore::layouts.superadmin')

@section('title')
User Management - Multi-Store Control Hub
@endsection

@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">User Management</h2>
        <a href="{{ route('superadmin.users.create') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium">
            + Add New User
        </a>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
        <p class="text-sm text-green-800">{{ session('success') }}</p>
    </div>
    @endif

    @if(session('error'))
    <div class="bg-red-50 border border-red-200 rounded-lg p-4">
        <p class="text-sm text-red-800">{{ session('error') }}</p>
    </div>
    @endif

    @if($users->count() > 0)
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Store Access</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Roles</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($users as $user)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">{{ $user->name }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $user->email }}</div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm text-gray-500">
                            @php
                                $accessibleStores = collect();
                                
                                // Super Admin or admin role users have access to all stores (including Main PMS)
                                if ($user->hasRole('Super Admin') || $user->hasRole('admin')) {
                                    $allStores = \Modules\MultiStore\Models\Store::whereNull('deleted_at')->get();
                                    $accessibleStores = $allStores;
                                    
                                    // Add Main PMS indicator
                                    $mainPmsName = \App\Services\CentralizedSettingsService::getCompanyName();
                                    $accessibleStores = $accessibleStores->prepend((object)[
                                        'id' => null,
                                        'name' => $mainPmsName . ' (Main PMS)',
                                        'is_main' => true
                                    ]);
                                } else {
                                    // Get stores from pivot table
                                    $accessibleStores = $user->stores()->whereNull('stores.deleted_at')->get();
                                    
                                    // Also include primary store if set
                                    if ($user->store_id) {
                                        $primaryStore = \Modules\MultiStore\Models\Store::find($user->store_id);
                                        if ($primaryStore && !$accessibleStores->contains('id', $primaryStore->id)) {
                                            $accessibleStores->push($primaryStore);
                                        }
                                    }
                                    
                                    // If user has no store_id and no stores in pivot, they access Main PMS
                                    if ($accessibleStores->count() === 0 && !$user->store_id) {
                                        $mainPmsName = \App\Services\CentralizedSettingsService::getCompanyName();
                                        $accessibleStores = collect([(object)[
                                            'id' => null,
                                            'name' => $mainPmsName . ' (Main PMS)',
                                            'is_main' => true
                                        ]]);
                                    }
                                }
                            @endphp
                            
                            @if($accessibleStores->count() > 0)
                                <div class="flex flex-wrap gap-1">
                                    @foreach($accessibleStores as $store)
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full {{ isset($store->is_main) && $store->is_main ? 'bg-purple-100 text-purple-800' : 'bg-green-100 text-green-800' }}">
                                            {{ $store->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-xs text-gray-400 italic">No store access</span>
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex flex-wrap gap-1">
                            @foreach($user->roles as $role)
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                {{ $role->name }}
                            </span>
                            @endforeach
                            @if($user->roles->count() === 0)
                            <span class="text-xs text-gray-400">No roles</span>
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <a href="{{ route('superadmin.users.edit', $user) }}" class="text-blue-600 hover:text-blue-900 mr-3">Edit</a>
                        @if($user->id !== auth()->id())
                        <form action="{{ route('superadmin.users.delete', $user) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        
        <div class="bg-gray-50 px-6 py-3 border-t border-gray-200">
            {{ $users->links() }}
        </div>
    </div>
    @else
    <div class="bg-white rounded-lg shadow-md p-12 text-center">
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
        </svg>
        <h3 class="mt-2 text-sm font-medium text-gray-900">No users found</h3>
        <p class="mt-1 text-sm text-gray-500">Get started by creating a new user.</p>
        <div class="mt-6">
            <a href="{{ route('superadmin.users.create') }}" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                + Add New User
            </a>
        </div>
    </div>
    @endif
</div>
@endsection

