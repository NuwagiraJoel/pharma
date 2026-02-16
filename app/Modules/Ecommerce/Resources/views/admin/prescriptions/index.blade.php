<x-app-layout>
    <x-slot name="header">
        {{ __('Prescriptions') }}
    </x-slot>

    <div class="space-y-4">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                <form method="GET" class="flex gap-4">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search..." class="flex-1 rounded-md border-gray-300 dark:border-gray-700">
                    <select name="status" class="rounded-md border-gray-300 dark:border-gray-700">
                        <option value="pending" {{ request('status', 'pending') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md">Filter</button>
                </form>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 p-4">
                @forelse($prescriptions as $prescription)
                <div class="border rounded-lg p-4 hover:shadow-lg transition">
                    <div class="mb-2">
                        <img src="{{ \App\Helpers\AssetHelper::safeImage($prescription->image_path) }}" alt="Prescription" class="w-full h-48 object-cover rounded">
                    </div>
                    <div class="text-sm space-y-1">
                        <p><strong>{{ $prescription->customer_name }}</strong></p>
                        <p>{{ $prescription->customer_email }}</p>
                        <p>{{ $prescription->customer_phone }}</p>
                        <p class="mt-2">
                            <span class="px-2 py-1 rounded-full text-xs {{ $prescription->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : ($prescription->status === 'approved' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') }}">
                                {{ ucfirst($prescription->status) }}
                            </span>
                        </p>
                    </div>
                    <div class="mt-4">
                        <a href="{{ route('admin.ecommerce.prescriptions.show', $prescription) }}" class="text-blue-600 hover:text-blue-900 text-sm">View Details</a>
                    </div>
                </div>
                @empty
                <div class="col-span-3 text-center py-8 text-gray-500">No prescriptions found</div>
                @endforelse
            </div>
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $prescriptions->links() }}
            </div>
        </div>
    </div>
</x-app-layout>

