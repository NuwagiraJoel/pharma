<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Prescription Details') }}
            </h2>
            <div class="flex gap-2">
                <a href="{{ route('admin.prescription.print', $prescription) }}" target="_blank"
                    class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                    Print
                </a>
                @if (!$prescription->sale_id)
                @can('prescriptions.edit')
                <a href="{{ route('admin.prescription.edit', $prescription) }}"
                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    Edit
                </a>
                @endcan
                @endif
                <a href="{{ route('admin.prescription.index') }}"
                    class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    Back
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    @if (session('success'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        {{ session('success') }}
                    </div>
                    @endif

                    @if (session('error'))
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        {{ session('error') }}
                    </div>
                    @endif

                    <!-- Store Information -->
                    @php
                    $store = null;
                    if ($prescription->store_id && \App\Support\MultiStoreHelper::available() && \Illuminate\Support\Facades\Schema::hasTable('stores')) {
                        try {
                            $store = \Modules\MultiStore\Models\Store::find($prescription->store_id);
                        } catch (\Exception $e) {
                            // Store table might not exist
                        }
                    }
                    
                    $companyName = \App\Services\CentralizedSettingsService::getCompanyName();
                    $storeContact = \App\Services\CentralizedSettingsService::getStoreContactInfo();
                    
                    $displayName = $store ? $store->name : $companyName;
                    $displayAddress = $store ? ($store->address ?: $storeContact['address']) : $storeContact['address'];
                    $displayPhone = $store ? ($store->phone ?: $storeContact['phone']) : $storeContact['phone'];
                    $displayEmail = $store ? ($store->email ?: $storeContact['email']) : $storeContact['email'];
                    @endphp
                    
                    @if($companyName || $displayAddress || $displayPhone || $displayEmail)
                    <div class="mb-6 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                        <div class="text-center">
                            {{-- Main PMS Company Name --}}
                            @if($companyName)
                            <div class="font-bold text-lg mb-2">{{ $companyName }}</div>
                            @endif
                            {{-- Branch/Store Name (if different from company name) --}}
                            @if($store && $store->name && $store->name != $companyName)
                            <div class="font-semibold text-base mb-2">{{ $displayName }}</div>
                            @endif
                            {{-- Store Address and Phone --}}
                            @if($displayAddress || $displayPhone || $displayEmail)
                            <div class="text-sm text-gray-600 dark:text-gray-400">
                                @if($displayAddress)
                                <div class="mb-1">{{ $displayAddress }}</div>
                                @endif
                                @if($displayPhone || $displayEmail)
                                <div>
                                    @if($displayPhone)
                                    <span>Phone: {{ $displayPhone }}</span>
                                    @endif
                                    @if($displayEmail)
                                    @if($displayPhone) <span class="mx-2">|</span> @endif
                                    <span>Email: {{ $displayEmail }}</span>
                                    @endif
                                </div>
                                @endif
                            </div>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Prescription Header -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <h3 class="text-lg font-semibold mb-2">Prescription Information</h3>
                            <dl class="space-y-1">
                                <dt class="text-sm font-medium text-gray-500">Prescription No</dt>
                                <dd class="text-sm font-semibold">{{ $prescription->prescription_no }}</dd>
                                <dt class="text-sm font-medium text-gray-500">Date</dt>
                                <dd class="text-sm">{{ $prescription->prescription_date->format('F d, Y') }}</dd>
                                <dt class="text-sm font-medium text-gray-500">Status</dt>
                                <dd class="text-sm">
                                    <span
                                        class="px-2 py-1 rounded text-xs font-medium {{ $prescription->status === 'completed' ? 'bg-green-100 text-green-800' : ($prescription->status === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800') }}">
                                        {{ ucfirst($prescription->status) }}
                                    </span>
                                </dd>
                                @if ($prescription->doctor)
                                <dt class="text-sm font-medium text-gray-500">Doctor</dt>
                                <dd class="text-sm">
                                    <a href="{{ route('admin.prescription.doctors.show', $prescription->doctor) }}"
                                        class="text-indigo-600 hover:text-indigo-900">
                                        {{ $prescription->doctor->name }}
                                    </a>
                                    @if ($prescription->doctor->specialization)
                                    <span class="text-gray-500"> - {{ $prescription->doctor->specialization }}</span>
                                    @endif
                                </dd>
                                @endif
                            </dl>
                        </div>

                        <div>
                            <h3 class="text-lg font-semibold mb-2">Patient Information</h3>
                            <dl class="space-y-1">
                                <dt class="text-sm font-medium text-gray-500">Name</dt>
                                <dd class="text-sm font-semibold">{{ $prescription->patient_name }}</dd>
                                @if ($prescription->patient_age)
                                <dt class="text-sm font-medium text-gray-500">Age</dt>
                                <dd class="text-sm">{{ $prescription->patient_age }}</dd>
                                @endif
                                @if ($prescription->patient_gender)
                                <dt class="text-sm font-medium text-gray-500">Gender</dt>
                                <dd class="text-sm">{{ ucfirst($prescription->patient_gender) }}</dd>
                                @endif
                                @if ($prescription->patient_phone)
                                <dt class="text-sm font-medium text-gray-500">Phone</dt>
                                <dd class="text-sm">{{ $prescription->patient_phone }}</dd>
                                @endif
                                @if ($prescription->patient_address)
                                <dt class="text-sm font-medium text-gray-500">Address</dt>
                                <dd class="text-sm">{{ $prescription->patient_address }}</dd>
                                @endif
                            </dl>
                        </div>
                    </div>

                    <!-- Linked Sale -->
                    @if ($prescription->sale_id)
                    <div class="mb-6 p-4 bg-green-50 dark:bg-green-900 rounded">
                        <h3 class="text-lg font-semibold mb-2">Linked Sale</h3>
                        <p class="text-sm mb-2">This prescription is linked to the following sale:</p>
                        <a href="{{ route('admin.pos.invoice.show', $prescription->sale) }}"
                            class="text-indigo-600 hover:text-indigo-900 font-semibold">
                            {{ $prescription->sale->invoice_no }}
                        </a>
                        <span class="text-gray-500 ml-2">
                            ({{ $prescription->sale->grand_total }})
                        </span>
                    </div>
                    @elseif ($availableSales && $availableSales->count() > 0)
                    <div class="mb-6 p-4 bg-yellow-50 dark:bg-yellow-900 rounded">
                        <h3 class="text-lg font-semibold mb-2">Link to Sale</h3>
                        <form action="{{ route('admin.prescription.link-sale', $prescription) }}" method="POST">
                            @csrf
                            <div class="flex gap-2 items-end">
                                <div class="flex-1">
                                    <label for="sale_id"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Select Sale
                                    </label>
                                    <select name="sale_id" id="sale_id" required
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                        <option value="">Select Sale</option>
                                        @foreach ($availableSales as $sale)
                                        <option value="{{ $sale->id }}">
                                            {{ $sale->invoice_no }} - ${{ number_format($sale->grand_total, 2) }} -
                                            {{ $sale->created_at->format('M d, Y') }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit"
                                    class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                                    Link Sale
                                </button>
                            </div>
                        </form>
                    </div>
                    @endif

                    <!-- Prescription Medicines -->
                    @if ($prescription->items && $prescription->items->count() > 0)
                    <div class="mb-6">
                        <h3 class="text-lg font-semibold mb-4">Medicines</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-700">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Medicine</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Strength</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Dosage</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Instructions</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Duration</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Quantity</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach ($prescription->items as $item)
                                    <tr>
                                        <td class="px-4 py-3 text-sm font-medium">
                                            {{ $item->product->name }}
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            {{ $item->strength ?? $item->product->strength ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            {{ $item->dosage ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            @if ($item->instructions)
                                                {{ $item->instructions }}
                                            @elseif ($item->time_of_day || $item->meal_relation)
                                                {{ $item->generateInstructions() }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            @if ($item->duration_days)
                                                {{ $item->duration_days }} {{ $item->duration_days == 1 ? 'Day' : 'Days' }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            {{ $item->total_quantity ?? '-' }}
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    <!-- Lab Tests -->
                    @if ($prescription->labTests && $prescription->labTests->count() > 0)
                    <div class="mb-6">
                        <h3 class="text-lg font-semibold mb-4">Recommended Lab Tests & Diagnostics</h3>
                        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
                            <ul class="list-disc list-inside space-y-2">
                                @foreach ($prescription->labTests as $labTest)
                                <li class="text-sm">
                                    <span class="font-medium">{{ $labTest->name }}</span>
                                    @if ($labTest->code)
                                        <span class="text-gray-500">({{ $labTest->code }})</span>
                                    @endif
                                    @if ($labTest->pivot->notes)
                                        <span class="text-gray-600 dark:text-gray-400"> - {{ $labTest->pivot->notes }}</span>
                                    @endif
                                </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    @endif

                    <!-- Diagnosis & Notes -->
                    @if ($prescription->diagnosis || $prescription->notes)
                    <div class="mb-6">
                        @if ($prescription->diagnosis)
                        <div class="mb-4">
                            <h4 class="font-semibold mb-2">Diagnosis</h4>
                            <p class="text-sm text-gray-600 dark:text-gray-400">{{ $prescription->diagnosis }}</p>
                        </div>
                        @endif
                        @if ($prescription->notes)
                        <div>
                            <h4 class="font-semibold mb-2">Notes</h4>
                            <p class="text-sm text-gray-600 dark:text-gray-400">{{ $prescription->notes }}</p>
                        </div>
                        @endif
                    </div>
                    @endif

                    <!-- Created By -->
                    @if ($prescription->creator)
                    <div class="text-xs text-gray-500">
                        Created by {{ $prescription->creator->name }} on
                        {{ $prescription->created_at->format('M d, Y h:i A') }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
