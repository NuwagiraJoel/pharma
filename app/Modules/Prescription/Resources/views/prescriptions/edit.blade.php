<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Edit Prescription') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <form action="{{ route('admin.prescription.update', $prescription) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                            <div>
                                <label for="doctor_id"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Doctor
                                </label>
                                <select name="doctor_id" id="doctor_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                    <option value="">Select Doctor (Optional)</option>
                                    @foreach ($doctors as $doctor)
                                    <option value="{{ $doctor->id }}" {{ old('doctor_id', $prescription->doctor_id) ==
                                        $doctor->id ? 'selected' : '' }}>
                                        {{ $doctor->name }}
                                        @if ($doctor->specialization)
                                        - {{ $doctor->specialization }}
                                        @endif
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="prescription_date"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Prescription Date *
                                </label>
                                <input type="date" name="prescription_date" id="prescription_date"
                                    value="{{ old('prescription_date', $prescription->prescription_date->format('Y-m-d')) }}"
                                    required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                @error('prescription_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <h3 class="text-lg font-semibold mb-4">Patient Information</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                            <div>
                                <label for="patient_name"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Patient Name *
                                </label>
                                <input type="text" name="patient_name" id="patient_name"
                                    value="{{ old('patient_name', $prescription->patient_name) }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                @error('patient_name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="patient_age"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Patient Age
                                </label>
                                <input type="text" name="patient_age" id="patient_age"
                                    value="{{ old('patient_age', $prescription->patient_age) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            </div>

                            <div>
                                <label for="patient_gender"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Gender
                                </label>
                                <select name="patient_gender" id="patient_gender"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                    <option value="">Select Gender</option>
                                    <option value="male" {{ old('patient_gender', $prescription->patient_gender) ==
                                        'male' ? 'selected' : '' }}>
                                        Male</option>
                                    <option value="female" {{ old('patient_gender', $prescription->patient_gender) ==
                                        'female' ? 'selected' : '' }}>
                                        Female</option>
                                    <option value="other" {{ old('patient_gender', $prescription->patient_gender) ==
                                        'other' ? 'selected' : '' }}>
                                        Other</option>
                                </select>
                            </div>

                            <div>
                                <label for="patient_phone"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Patient Phone
                                </label>
                                <input type="text" name="patient_phone" id="patient_phone"
                                    value="{{ old('patient_phone', $prescription->patient_phone) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            </div>

                            <div class="md:col-span-2">
                                <label for="patient_address"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Patient Address
                                </label>
                                <textarea name="patient_address" id="patient_address" rows="2"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('patient_address', $prescription->patient_address) }}</textarea>
                            </div>
                        </div>

                        <h3 class="text-lg font-semibold mb-4">Prescription Details</h3>
                        <div class="mb-6">
                            <div class="mb-4">
                                <label for="diagnosis"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Diagnosis
                                </label>
                                <textarea name="diagnosis" id="diagnosis" rows="3"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('diagnosis', $prescription->diagnosis) }}</textarea>
                            </div>

                            <div class="mb-4">
                                <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Notes
                                </label>
                                <textarea name="notes" id="notes" rows="3"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('notes', $prescription->notes) }}</textarea>
                            </div>

                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Status *
                                </label>
                                <select name="status" id="status" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                    <option value="active" {{ old('status', $prescription->status) == 'active' ?
                                        'selected' : '' }}>
                                        Active</option>
                                    <option value="completed" {{ old('status', $prescription->status) == 'completed' ?
                                        'selected' : '' }}>Completed
                                    </option>
                                    <option value="cancelled" {{ old('status', $prescription->status) == 'cancelled' ?
                                        'selected' : '' }}>Cancelled
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center justify-end">
                            <a href="{{ route('admin.prescription.show', $prescription) }}"
                                class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded mr-2">
                                Cancel
                            </a>
                            <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                Update Prescription
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>






















