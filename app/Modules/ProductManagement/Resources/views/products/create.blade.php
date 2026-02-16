<x-app-layout>
    <x-slot name="header">
        {{ __('Add Product') }}
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    @if (session('error'))
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        {{ session('error') }}
                    </div>
                    @endif

                    @if (session('success'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        {{ session('success') }}
                    </div>
                    @endif

                    <form action="{{ route('admin.products.store') }}" method="POST" id="productForm">
                        @csrf

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                            <!-- Product Name -->
                            <div class="md:col-span-2">
                                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Product Name *
                                </label>
                                <input type="text" name="name" id="name" value="{{ old('name') }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                @error('name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Category -->
                            <div>
                                <label for="category_id"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Category
                                </label>
                                <div class="flex gap-2">
                                    <select name="category_id" id="category_id"
                                        class="searchable-select flex-1 mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                        <option value="">Select Category</option>
                                        @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                        @endforeach
                                    </select>
                                    <button type="button" onclick="openCategoryModal()"
                                        class="mt-1 px-3 py-2 bg-green-500 hover:bg-green-700 text-white rounded-md text-sm font-semibold"
                                        title="Add New Category">
                                        +
                                    </button>
                                </div>
                                @error('category_id')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Vendor -->
                            <div>
                                <label for="vendor_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Vendor
                                </label>
                                <select name="vendor_id" id="vendor_id"
                                    class="searchable-select mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                    <option value="">Select Vendor</option>
                                    @foreach ($vendors as $vendor)
                                    <option value="{{ $vendor->id }}" {{ old('vendor_id') == $vendor->id ? 'selected' : '' }}>
                                        {{ $vendor->name }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('vendor_id')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- SKU -->
                            <div>
                                <label for="sku" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    SKU
                                </label>
                                <input type="text" name="sku" id="sku" value="{{ old('sku') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600"
                                    placeholder="Auto-generated if left empty">
                                @error('sku')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Barcode -->
                            <div>
                                <label for="barcode" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Barcode
                                </label>
                                <input type="text" name="barcode" id="barcode" value="{{ old('barcode') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600"
                                    placeholder="Auto-generated if left empty">
                                @error('barcode')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Strength -->
                            <div>
                                <label for="strength" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Strength
                                </label>
                                <input type="text" name="strength" id="strength" value="{{ old('strength') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600"
                                    placeholder="e.g., 500mg">
                                @error('strength')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Unit Type -->
                            <div>
                                <label for="unit_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Unit Type *
                                </label>
                                <div class="flex gap-2">
                                    <select name="unit_type" id="unit_type" required
                                        class="searchable-select flex-1 mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                        <option value="">Select Unit Type</option>
                                        @foreach ($unitTypes as $unit)
                                        <option value="{{ $unit }}" {{ old('unit_type') == $unit ? 'selected' : '' }}>
                                            {{ ucfirst($unit) }}
                                        </option>
                                        @endforeach
                                    </select>
                                    <button type="button" onclick="openUnitTypeModal()"
                                        class="mt-1 px-3 py-2 bg-green-500 hover:bg-green-700 text-white rounded-md text-sm font-semibold"
                                        title="Add New Unit Type">
                                        +
                                    </button>
                                </div>
                                @error('unit_type')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Purchase Price (Cost) - MANDATORY -->
                            <div>
                                <label for="purchase_price"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Purchase Price (Cost) *
                                </label>
                                <input type="number" name="purchase_price" id="purchase_price" step="0.01" min="0" required
                                    value="{{ old('purchase_price') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                @error('purchase_price')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Selling Price - MANDATORY -->
                            <div>
                                <label for="price" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Selling Price *
                                </label>
                                <input type="number" name="price" id="price" step="0.01" min="0" required
                                    value="{{ old('price') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                @error('price')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Low Stock Threshold -->
                            <div>
                                <label for="low_stock_threshold"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Low Stock Threshold
                                </label>
                                <input type="number" name="low_stock_threshold" id="low_stock_threshold" min="0"
                                    value="{{ old('low_stock_threshold') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                @error('low_stock_threshold')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Status -->
                            <div>
                                <label for="is_active" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Status
                                </label>
                                <select name="is_active" id="is_active"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                    <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ old('is_active') == '0' ? 'selected' : '' }}>Inactive</option>
                                </select>
                                @error('is_active')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Initial Stock Section - MANDATORY -->
                        <div class="border-t border-gray-200 dark:border-gray-700 pt-6 mb-6">
                            <h3 class="text-lg font-semibold mb-2">Initial Stock & Batch Information *</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                                Every product must have an initial batch with expiry date for inventory tracking.
                            </p>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <!-- Batch No - MANDATORY -->
                                <div>
                                    <label for="batch_no" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Batch Number *
                                    </label>
                                    <input type="text" name="batch_no" id="batch_no" value="{{ old('batch_no') }}" required
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                    @error('batch_no')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Expiry Date - MANDATORY -->
                                <div>
                                    <label for="expiry_date"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Expiry Date *
                                    </label>
                                    <input type="date" name="expiry_date" id="expiry_date" value="{{ old('expiry_date') }}" required
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                    @error('expiry_date')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Stock Quantity - MANDATORY -->
                                <div>
                                    <label for="stock" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Initial Stock Quantity *
                                    </label>
                                    <input type="number" name="stock" id="stock" min="0" value="{{ old('stock') }}" required
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                    @error('stock')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="mb-6">
                            <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Description
                            </label>
                            <textarea name="description" id="description" rows="3"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">{{ old('description') }}</textarea>
                            @error('description')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Form Actions -->
                        <div class="flex items-center justify-end gap-3">
                            <a href="{{ route('admin.products.index') }}"
                                class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                                Cancel
                            </a>
                            <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                Create Product
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Modal -->
    <div id="categoryModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white dark:bg-gray-800 rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4">Add New Category</h3>
            <form id="categoryForm">
                @csrf
                <div class="mb-4">
                    <label for="category_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Category Name *
                    </label>
                    <input type="text" id="category_name" name="name" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                </div>
                <div class="mb-4">
                    <label for="category_description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Description
                    </label>
                    <textarea id="category_description" name="description" rows="3"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600"></textarea>
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeCategoryModal()"
                        class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                        Cancel
                    </button>
                    <button type="submit"
                        class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                        Create Category
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Unit Type Modal -->
    <div id="unitTypeModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white dark:bg-gray-800 rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4">Add New Unit Type</h3>
            <form id="unitTypeForm">
                @csrf
                <div class="mb-4">
                    <label for="unit_type_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Unit Type Name * (lowercase, e.g., "tablets", "ml")
                    </label>
                    <input type="text" id="unit_type_name" name="name" required pattern="[a-z]+"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600"
                        placeholder="e.g., tablets">
                    <p class="mt-1 text-xs text-gray-500">Only lowercase letters allowed</p>
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeUnitTypeModal()"
                        class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                        Cancel
                    </button>
                    <button type="submit"
                        class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                        Create Unit Type
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Category Modal Functions
        function openCategoryModal() {
            document.getElementById('categoryModal').classList.remove('hidden');
        }

        function closeCategoryModal() {
            document.getElementById('categoryModal').classList.add('hidden');
            document.getElementById('categoryForm').reset();
        }

        document.getElementById('categoryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('{{ route("admin.products.categories.store") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Add new category to select
                    const select = document.getElementById('category_id');
                    const option = document.createElement('option');
                    option.value = data.category.id;
                    option.textContent = data.category.name;
                    option.selected = true;
                    select.appendChild(option);
                    
                    closeCategoryModal();
                    
                    // Show success message
                    alert('Category created successfully!');
                } else {
                    alert('Error: ' + (data.message || 'Failed to create category'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while creating the category');
            });
        });

        // Unit Type Modal Functions
        function openUnitTypeModal() {
            document.getElementById('unitTypeModal').classList.remove('hidden');
        }

        function closeUnitTypeModal() {
            document.getElementById('unitTypeModal').classList.add('hidden');
            document.getElementById('unitTypeForm').reset();
        }

        document.getElementById('unitTypeForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('{{ route("admin.products.units.store") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Add new unit type to select
                    const select = document.getElementById('unit_type');
                    const option = document.createElement('option');
                    option.value = data.unit_type;
                    option.textContent = data.unit_type.charAt(0).toUpperCase() + data.unit_type.slice(1);
                    option.selected = true;
                    select.appendChild(option);
                    
                    closeUnitTypeModal();
                    
                    // Show success message
                    alert('Unit type created successfully!');
                } else {
                    alert('Error: ' + (data.message || 'Failed to create unit type'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while creating the unit type');
            });
        });

        // Close modals when clicking outside
        document.getElementById('categoryModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCategoryModal();
            }
        });

        document.getElementById('unitTypeModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeUnitTypeModal();
            }
        });
    </script>
</x-app-layout>
