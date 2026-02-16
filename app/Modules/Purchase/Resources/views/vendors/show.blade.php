<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Vendor Details') }}
            </h2>
            <div class="flex gap-2">
                @can('purchase.edit')
                <a href="{{ route('admin.purchase.vendors.edit', $vendor) }}"
                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    Edit
                </a>
                @endcan
                <a href="{{ route('admin.purchase.vendors.index') }}"
                    class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    Back
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Vendor Info -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <h3 class="text-lg font-semibold mb-4">Vendor Information</h3>
                        <dl class="grid grid-cols-1 gap-4">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Name</dt>
                                <dd class="mt-1 text-sm">{{ $vendor->name }}</dd>
                            </div>
                            @if ($vendor->company_name)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Company</dt>
                                <dd class="mt-1 text-sm">{{ $vendor->company_name }}</dd>
                            </div>
                            @endif
                            @if ($vendor->email)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Email</dt>
                                <dd class="mt-1 text-sm">{{ $vendor->email }}</dd>
                            </div>
                            @endif
                            @if ($vendor->phone)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Phone</dt>
                                <dd class="mt-1 text-sm">{{ $vendor->phone }}</dd>
                            </div>
                            @endif
                            @if ($vendor->address)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Address</dt>
                                <dd class="mt-1 text-sm">{{ $vendor->address }}</dd>
                            </div>
                            @endif
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Status</dt>
                                <dd class="mt-1 text-sm">
                                    @if ($vendor->is_active)
                                    <span class="text-green-600">Active</span>
                                    @else
                                    <span class="text-gray-500">Inactive</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Purchase History -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <h3 class="text-lg font-semibold mb-4">Recent Purchases</h3>
                        @if ($vendor->purchases->count() > 0)
                        <div class="space-y-3">
                            @foreach ($vendor->purchases as $purchase)
                            <div class="border-b border-gray-200 dark:border-gray-700 pb-3">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <a href="{{ route('admin.purchase.show', $purchase) }}"
                                            class="text-indigo-600 hover:text-indigo-900 font-medium">
                                            {{ $purchase->invoice_no }}
                                        </a>
                                        <div class="text-sm text-gray-500">
                                            {{ $purchase->purchase_date->format('M d, Y') }}
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-semibold">${{ number_format($purchase->grand_total, 2) }}</div>
                                        <span
                                            class="text-xs px-2 py-1 rounded {{ $purchase->payment_status === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                            {{ ucfirst($purchase->payment_status) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <p class="text-gray-500 text-sm">No purchases yet.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

