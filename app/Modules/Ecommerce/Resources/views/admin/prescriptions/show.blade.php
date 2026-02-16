<x-app-layout>
    <x-slot name="header">
        {{ __('Prescription Review') }}
    </x-slot>

    <div class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">Prescription Image</h3>
                <img src="{{ \App\Helpers\AssetHelper::safeImage($prescription->image_path) }}" alt="Prescription" class="w-full rounded-lg">
            </div>

            <div class="space-y-6">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold mb-4">Customer Information</h3>
                    <div class="space-y-2 text-sm">
                        <p><strong>Name:</strong> {{ $prescription->customer_name }}</p>
                        <p><strong>Email:</strong> {{ $prescription->customer_email }}</p>
                        <p><strong>Phone:</strong> {{ $prescription->customer_phone }}</p>
                        <p><strong>Status:</strong> 
                            <span class="px-2 py-1 rounded-full text-xs {{ $prescription->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : ($prescription->status === 'approved' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') }}">
                                {{ ucfirst($prescription->status) }}
                            </span>
                        </p>
                    </div>
                </div>

                @if($prescription->status === 'pending')
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold mb-4">Review Prescription</h3>
                    
                    <form method="POST" action="{{ route('admin.ecommerce.prescriptions.approve', $prescription) }}" class="mb-4">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-sm font-medium mb-2">Notes (Optional)</label>
                            <textarea name="admin_notes" rows="3" class="w-full rounded-md border-gray-300 dark:border-gray-700"></textarea>
                        </div>
                        <button type="submit" class="w-full px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">Approve</button>
                    </form>

                    <form method="POST" action="{{ route('admin.ecommerce.prescriptions.reject', $prescription) }}">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-sm font-medium mb-2">Rejection Reason <span class="text-red-500">*</span></label>
                            <textarea name="admin_notes" rows="3" required class="w-full rounded-md border-gray-300 dark:border-gray-700"></textarea>
                        </div>
                        <button type="submit" class="w-full px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">Reject</button>
                    </form>
                </div>
                @else
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold mb-4">Review Details</h3>
                    <div class="text-sm space-y-2">
                        <p><strong>Reviewed by:</strong> {{ $prescription->reviewer->name ?? 'N/A' }}</p>
                        <p><strong>Reviewed at:</strong> {{ $prescription->reviewed_at ? $prescription->reviewed_at->format('M d, Y H:i') : 'N/A' }}</p>
                        @if($prescription->admin_notes)
                        <p><strong>Notes:</strong> {{ $prescription->admin_notes }}</p>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>

