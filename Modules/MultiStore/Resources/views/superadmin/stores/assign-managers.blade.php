@extends('multistore::layouts.superadmin')

@section('title')
Assign Managers - Multi-Store Control Hub
@endsection

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800">Assign Managers: {{ $store->name }}</h2>
            <a href="{{ route('superadmin.stores.index') }}" class="text-blue-600 hover:text-blue-800">← Back to Stores</a>
        </div>
        
        <form action="{{ route('superadmin.stores.assign-managers.store', $store) }}" method="POST">
            @csrf
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Select Managers</label>
                <div class="space-y-2 max-h-96 overflow-y-auto border border-gray-200 rounded-md p-4">
                    @forelse($allUsers ?? [] as $user)
                    <label class="flex items-center">
                        <input type="checkbox" name="user_ids[]" value="{{ $user->id }}" 
                            {{ $store->users->contains($user->id) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <span class="ml-2 text-sm text-gray-700">{{ $user->name }} ({{ $user->email }})</span>
                    </label>
                    @empty
                    <p class="text-sm text-gray-500">No users available</p>
                    @endforelse
                </div>
            </div>
            
            <div class="mb-4">
                <label for="primary_user_id" class="block text-sm font-medium text-gray-700 mb-2">Primary Manager</label>
                <select name="primary_user_id" id="primary_user_id"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Select Primary Manager</option>
                    @foreach($allUsers as $user)
                    <option value="{{ $user->id }}" {{ $store->users->where('pivot.is_primary', true)->first()?->id === $user->id ? 'selected' : '' }}>
                        {{ $user->name }} ({{ $user->email }})
                    </option>
                    @endforeach
                </select>
            </div>
            
            <div class="flex justify-end space-x-3">
                <a href="{{ route('superadmin.stores.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md">
                    Assign Managers
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

