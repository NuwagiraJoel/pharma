<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Doctor Details') }}
            </h2>
            <div class="flex gap-2">
                @can('doctors.edit')
                <a href="{{ route('admin.prescription.doctors.edit', $doctor) }}"
                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    Edit
                </a>
                @endcan
                <a href="{{ route('admin.prescription.doctors.index') }}"
                    class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    Back
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Doctor Info -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <h3 class="text-lg font-semibold mb-4">Doctor Information</h3>
                        <dl class="grid grid-cols-1 gap-4">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Name</dt>
                                <dd class="mt-1 text-sm">{{ $doctor->name }}</dd>
                            </div>
                            @if ($doctor->specialization)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Specialization</dt>
                                <dd class="mt-1 text-sm">{{ $doctor->specialization }}</dd>
                            </div>
                            @endif
                            @if ($doctor->license_number)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">License Number</dt>
                                <dd class="mt-1 text-sm">{{ $doctor->license_number }}</dd>
                            </div>
                            @endif
                            @if ($doctor->email)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Email</dt>
                                <dd class="mt-1 text-sm">{{ $doctor->email }}</dd>
                            </div>
                            @endif
                            @if ($doctor->phone)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Phone</dt>
                                <dd class="mt-1 text-sm">{{ $doctor->phone }}</dd>
                            </div>
                            @endif
                            @if ($doctor->address)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Address</dt>
                                <dd class="mt-1 text-sm">{{ $doctor->address }}</dd>
                            </div>
                            @endif
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Status</dt>
                                <dd class="mt-1 text-sm">
                                    @if ($doctor->is_active)
                                    <span class="text-green-600">Active</span>
                                    @else
                                    <span class="text-gray-500">Inactive</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Prescription History -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <h3 class="text-lg font-semibold mb-4">Recent Prescriptions</h3>
                        @if ($doctor->prescriptions->count() > 0)
                        <div class="space-y-3">
                            @foreach ($doctor->prescriptions as $prescription)
                            <div class="border-b border-gray-200 dark:border-gray-700 pb-3">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <a href="{{ route('admin.prescription.show', $prescription) }}"
                                            class="text-indigo-600 hover:text-indigo-900 font-medium">
                                            {{ $prescription->prescription_no }}
                                        </a>
                                        <div class="text-sm text-gray-500">
                                            {{ $prescription->patient_name }}
                                        </div>
                                        <div class="text-xs text-gray-400">
                                            {{ $prescription->prescription_date->format('M d, Y') }}
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span
                                            class="text-xs px-2 py-1 rounded {{ $prescription->status === 'completed' ? 'bg-green-100 text-green-800' : ($prescription->status === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800') }}">
                                            {{ ucfirst($prescription->status) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <p class="text-gray-500 text-sm">No prescriptions yet.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

