<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Create New Prescription') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <form action="{{ route('admin.prescription.store') }}" method="POST" id="prescriptionForm">
                        @csrf

                        <!-- Doctor & Date -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="doctor_id"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Doctor
                                    </label>
                                    <button type="button" onclick="openDoctorModal()"
                                        class="text-xs text-blue-600 hover:text-blue-800 dark:text-blue-400 font-semibold">
                                        + Add Doctor
                                    </button>
                                </div>
                                <select name="doctor_id" id="doctor_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <option value="">Select Doctor (Optional)</option>
                                    @foreach ($doctors as $doctor)
                                    <option value="{{ $doctor->id }}">{{ $doctor->name }}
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
                                    value="{{ old('prescription_date', date('Y-m-d')) }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                @error('prescription_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Patient Information -->
                        <h3 class="text-lg font-semibold mb-4">Patient Information</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                            <div>
                                <label for="patient_name"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Patient Name *
                                </label>
                                <input type="text" name="patient_name" id="patient_name"
                                    value="{{ old('patient_name') }}" required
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
                                <input type="text" name="patient_age" id="patient_age" value="{{ old('patient_age') }}"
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
                                    <option value="male" {{ old('patient_gender')=='male' ? 'selected' : '' }}>Male
                                    </option>
                                    <option value="female" {{ old('patient_gender')=='female' ? 'selected' : '' }}>
                                        Female
                                    </option>
                                    <option value="other" {{ old('patient_gender')=='other' ? 'selected' : '' }}>Other
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label for="patient_phone"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Patient Phone
                                </label>
                                <input type="text" name="patient_phone" id="patient_phone"
                                    value="{{ old('patient_phone') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            </div>

                            <div class="md:col-span-2">
                                <label for="patient_address"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Patient Address
                                </label>
                                <textarea name="patient_address" id="patient_address" rows="2"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('patient_address') }}</textarea>
                            </div>
                        </div>

                        <!-- Medicine Selection Section -->
                        <h3 class="text-lg font-semibold mb-4">Medicines</h3>
                        <div class="mb-6">
                            <!-- Search & Add Medicine -->
                            <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                <label for="medicine_search"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Search & Add Medicine
                                </label>
                                <div class="flex gap-2">
                                    <select id="medicine_search" class="flex-1 searchable-select rounded-md border-gray-300 shadow-sm">
                                        <option value="">Type to search medicines...</option>
                                        @foreach ($products as $product)
                                        <option value="{{ $product->id }}" 
                                            data-name="{{ $product->name }}"
                                            data-strength="{{ $product->strength ?? '' }}"
                                            data-unit="{{ $product->unit_type ?? 'tablets' }}">
                                            {{ $product->name }}
                                            @if($product->strength) ({{ $product->strength }}) @endif
                                        </option>
                                        @endforeach
                                    </select>
                                    <button type="button" onclick="addMedicine()"
                                        class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                        Add Medicine
                                    </button>
                                </div>
                            </div>

                            <!-- Medicine Items Table -->
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700" id="medicinesTable">
                                    <thead class="bg-gray-50 dark:bg-gray-700">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Medicine</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Strength</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Dosage</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Time of Day</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Meal Relation</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Duration</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Quantity</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Instructions</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700" id="medicinesTableBody">
                                        <!-- Dynamic rows will be added here -->
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Lab Tests Section -->
                        <h3 class="text-lg font-semibold mb-4">Recommended Lab Tests & Diagnostics</h3>
                        <div class="mb-6">
                            <label for="lab_tests"
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Select Lab Tests
                            </label>
                            @if($labTests && $labTests->count() > 0)
                            <select name="lab_tests[]" id="lab_tests" multiple
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                style="min-height: 120px;">
                                @foreach ($labTests as $labTest)
                                <option value="{{ $labTest->id }}">{{ $labTest->name }}
                                    @if($labTest->code) ({{ $labTest->code }}) @endif
                                </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Hold Ctrl/Cmd to select multiple tests
                            </p>
                            @else
                            <div class="mt-1 p-4 bg-yellow-50 dark:bg-yellow-900 rounded-md border border-yellow-200 dark:border-yellow-700">
                                <p class="text-sm text-yellow-800 dark:text-yellow-200">
                                    No lab tests available. Please contact administrator to add lab tests.
                                </p>
                            </div>
                            @endif
                        </div>

                        <!-- Prescription Details -->
                        <h3 class="text-lg font-semibold mb-4">Prescription Details</h3>
                        <div class="mb-6">
                            <div class="mb-4">
                                <label for="diagnosis"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Diagnosis
                                </label>
                                <textarea name="diagnosis" id="diagnosis" rows="3"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('diagnosis') }}</textarea>
                            </div>

                            <div>
                                <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Notes
                                </label>
                                <textarea name="notes" id="notes" rows="3"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('notes') }}</textarea>
                            </div>
                        </div>

                        <div class="flex items-center justify-end">
                            <a href="{{ route('admin.prescription.index') }}"
                                class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded mr-2">
                                Cancel
                            </a>
                            <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                Create Prescription
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Doctor Modal -->
    <div id="doctorModal"
        style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); z-index: 1000; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div
            style="background: white; padding: 25px; border-radius: 12px; max-width: 500px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
            <h3 style="margin-bottom: 20px; font-size: 20px; font-weight: 700; color: #212121;">Add New Doctor</h3>
            <form id="doctorForm">
                @csrf
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #555;">Name *</label>
                    <input type="text" id="doctorName" required
                        style="width: 100%; padding: 10px; border: 2px solid #E0E0E0; border-radius: 6px; font-size: 14px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label
                        style="display: block; margin-bottom: 5px; font-weight: 600; color: #555;">Specialization</label>
                    <input type="text" id="doctorSpecialization"
                        style="width: 100%; padding: 10px; border: 2px solid #E0E0E0; border-radius: 6px; font-size: 14px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #555;">License
                        Number</label>
                    <input type="text" id="doctorLicense"
                        style="width: 100%; padding: 10px; border: 2px solid #E0E0E0; border-radius: 6px; font-size: 14px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #555;">Phone</label>
                    <input type="text" id="doctorPhone"
                        style="width: 100%; padding: 10px; border: 2px solid #E0E0E0; border-radius: 6px; font-size: 14px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #555;">Email</label>
                    <input type="email" id="doctorEmail"
                        style="width: 100%; padding: 10px; border: 2px solid #E0E0E0; border-radius: 6px; font-size: 14px;">
                </div>
                <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="closeDoctorModal()"
                        style="padding: 10px 20px; border: 2px solid #ddd; background: white; border-radius: 6px; cursor: pointer; font-weight: 600;">Cancel</button>
                    <button type="submit"
                        style="padding: 10px 20px; background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">Add
                        Doctor</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let medicineRowIndex = 0;
        const products = @json($products->keyBy('id'));

        function openDoctorModal() {
            document.getElementById('doctorModal').style.display = 'flex';
        }

        function closeDoctorModal() {
            document.getElementById('doctorModal').style.display = 'none';
            document.getElementById('doctorForm').reset();
        }

        function addMedicine() {
            const select = document.getElementById('medicine_search');
            const selectedOption = select.options[select.selectedIndex];
            
            if (!selectedOption || !selectedOption.value) {
                alert('Please select a medicine first');
                return;
            }

            const productId = selectedOption.value;
            
            // Check if this medicine is already added
            const existingRows = document.querySelectorAll(`tr.medicine-row[data-product-id="${productId}"]`);
            if (existingRows.length > 0) {
                alert('This medicine is already added. Please select a different medicine.');
                return;
            }
            
            const product = products[productId];
            
            if (!product) {
                alert('Product not found');
                return;
            }

            const tbody = document.getElementById('medicinesTableBody');
            const row = document.createElement('tr');
            row.className = 'medicine-row';
            row.dataset.productId = productId;

            const medicineName = product.name;
            const strength = product.strength || '';
            const unitType = product.unit_type || 'tablets';

            row.innerHTML = `
                <td class="px-4 py-3">
                    <input type="hidden" name="items[${medicineRowIndex}][product_id]" value="${productId}">
                    <span class="font-medium">${medicineName}</span>
                </td>
                <td class="px-4 py-3">
                    <input type="text" name="items[${medicineRowIndex}][strength]" value="${strength}"
                        class="w-full rounded-md border-gray-300 shadow-sm" placeholder="e.g., 500mg">
                </td>
                <td class="px-4 py-3">
                    <input type="text" name="items[${medicineRowIndex}][dosage]" value="1 ${unitType}"
                        class="w-full rounded-md border-gray-300 shadow-sm" placeholder="e.g., 1 Tablet">
                </td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap gap-2">
                        <label class="flex items-center">
                            <input type="checkbox" name="items[${medicineRowIndex}][time_of_day][]" value="morning" class="time-checkbox">
                            <span class="ml-1 text-sm">Morning</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" name="items[${medicineRowIndex}][time_of_day][]" value="afternoon" class="time-checkbox">
                            <span class="ml-1 text-sm">Afternoon</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" name="items[${medicineRowIndex}][time_of_day][]" value="evening" class="time-checkbox">
                            <span class="ml-1 text-sm">Evening</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" name="items[${medicineRowIndex}][time_of_day][]" value="night" class="time-checkbox">
                            <span class="ml-1 text-sm">Night</span>
                        </label>
                    </div>
                </td>
                <td class="px-4 py-3">
                    <select name="items[${medicineRowIndex}][meal_relation]"
                        class="w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">Select</option>
                        <option value="before_meal">Before Meal</option>
                        <option value="after_meal">After Meal</option>
                        <option value="with_food">With Food</option>
                        <option value="empty_stomach">Empty Stomach</option>
                    </select>
                </td>
                <td class="px-4 py-3">
                    <input type="number" name="items[${medicineRowIndex}][duration_days]" min="1" value="7"
                        class="w-full rounded-md border-gray-300 shadow-sm duration-input" placeholder="Days">
                </td>
                <td class="px-4 py-3">
                    <input type="number" name="items[${medicineRowIndex}][total_quantity]" min="1"
                        class="w-full rounded-md border-gray-300 shadow-sm quantity-input" placeholder="Qty">
                </td>
                <td class="px-4 py-3">
                    <textarea name="items[${medicineRowIndex}][instructions]" rows="2"
                        class="w-full rounded-md border-gray-300 shadow-sm instructions-input" placeholder="Auto-generated"></textarea>
                </td>
                <td class="px-4 py-3">
                    <button type="button" onclick="removeMedicineRow(this)" class="text-red-600 hover:text-red-900">
                        Remove
                    </button>
                </td>
            `;

            tbody.appendChild(row);
            medicineRowIndex++;

            // Reset select and clear search input
            select.selectedIndex = 0;
            
            // Clear search input and reset all option displays
            const wrapper = select.parentElement;
            if (wrapper && wrapper.classList.contains('relative')) {
                const searchInput = wrapper.querySelector('input[type="text"]');
                if (searchInput) {
                    searchInput.value = '';
                    // Reset all option displays to show all medicines
                    Array.from(select.options).forEach(option => {
                        option.style.display = '';
                    });
                }
            }

            // Attach event listeners to generate instructions
            attachInstructionGenerator(row);
        }
        
        function removeMedicineRow(button) {
            const row = button.closest('tr');
            const productId = row.dataset.productId;
            row.remove();
            
            // Clear search input to show all medicines again
            const select = document.getElementById('medicine_search');
            const wrapper = select.parentElement;
            if (wrapper && wrapper.classList.contains('relative')) {
                const searchInput = wrapper.querySelector('input[type="text"]');
                if (searchInput) {
                    searchInput.value = '';
                    // Reset all option displays
                    Array.from(select.options).forEach(option => {
                        option.style.display = '';
                    });
                }
            }
        }

        function removeMedicineRow(button) {
            const row = button.closest('tr');
            row.remove();
        }

        function attachInstructionGenerator(row) {
            const timeCheckboxes = row.querySelectorAll('.time-checkbox');
            const mealSelect = row.querySelector('select[name*="[meal_relation]"]');
            const dosageInput = row.querySelector('input[name*="[dosage]"]');
            const instructionsInput = row.querySelector('.instructions-input');

            function generateInstructions() {
                const parts = [];
                
                // Dosage
                if (dosageInput.value) {
                    parts.push(dosageInput.value);
                }

                // Time of day
                const selectedTimes = Array.from(timeCheckboxes)
                    .filter(cb => cb.checked)
                    .map(cb => cb.value.charAt(0).toUpperCase() + cb.value.slice(1));
                
                if (selectedTimes.length > 0) {
                    parts.push(selectedTimes.join(' & '));
                }

                // Meal relation
                if (mealSelect.value) {
                    const mealLabels = {
                        'before_meal': 'Before Meal',
                        'after_meal': 'After Meal',
                        'with_food': 'With Food',
                        'empty_stomach': 'Empty Stomach'
                    };
                    parts.push(mealLabels[mealSelect.value] || mealSelect.value);
                }

                instructionsInput.value = parts.join(' - ');
            }

            timeCheckboxes.forEach(cb => cb.addEventListener('change', generateInstructions));
            mealSelect.addEventListener('change', generateInstructions);
            dosageInput.addEventListener('input', generateInstructions);
        }

        // Doctor Modal Script
        let isSubmittingDoctor = false;
        document.getElementById('doctorForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            
            // Prevent double submission
            if (isSubmittingDoctor) {
                return;
            }
            isSubmittingDoctor = true;
            
            const formData = {
                name: document.getElementById('doctorName').value,
                specialization: document.getElementById('doctorSpecialization').value,
                license_number: document.getElementById('doctorLicense').value,
                phone: document.getElementById('doctorPhone').value,
                email: document.getElementById('doctorEmail').value,
            };

            try {
                const response = await fetch('{{ route("admin.prescription.doctors.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(formData)
                });

                // Check if response is OK
                if (!response.ok) {
                    const errorData = await response.json().catch(() => ({ message: 'Server error occurred' }));
                    throw new Error(errorData.message || `HTTP error! status: ${response.status}`);
                }

                const data = await response.json();
                if (data.success) {
                    const select = document.getElementById('doctor_id');
                    
                    // Check if option already exists
                    const existingOption = Array.from(select.options).find(opt => opt.value == data.doctor.id);
                    if (!existingOption) {
                        const option = document.createElement('option');
                        option.value = data.doctor.id;
                        option.textContent = data.doctor.name + (data.doctor.specialization ? ' - ' + data.doctor.specialization : '');
                        select.appendChild(option);
                    }
                    select.value = data.doctor.id;
                    closeDoctorModal();
                    
                    if (data.existing) {
                        alert('Doctor already exists. Selected existing doctor.');
                    } else {
                        alert('Doctor added successfully');
                    }
                } else {
                    alert(data.message || 'Failed to add doctor');
                }
            } catch (error) {
                console.error('Error adding doctor:', error);
                alert('Error adding doctor: ' + error.message);
            } finally {
                isSubmittingDoctor = false;
            }
        });

        document.getElementById('doctorModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeDoctorModal();
            }
        });
    </script>
</x-app-layout>
