<x-app-layout>
    <x-slot name="header">
        {{ __('Prescriptions') }}
    </x-slot>

    <div class="space-y-6">
        <div class="flex justify-between items-center">
            <form method="GET" class="flex gap-2 flex-wrap">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search by RX, patient, phone') }}"
                    class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2">

                <select name="status"
                    class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2">
                    <option value="">{{ __('All Status') }}</option>
                    <option value="active" @selected(request('status')==='active')>{{ __('Active') }}</option>
                    <option value="completed" @selected(request('status')==='completed')>{{ __('Completed') }}</option>
                    <option value="cancelled" @selected(request('status')==='cancelled')>{{ __('Cancelled') }}</option>
                </select>

                <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">{{ __('Filter') }}</button>
            </form>

            <a href="{{ route('admin.prescription.create') }}"
                class="px-4 py-2 bg-green-600 text-white text-sm rounded-md hover:bg-green-700">
                {{ __('New Prescription') }}
            </a>
        </div>

        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('RX No') }}</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Patient') }}</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Doctor') }}</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Date') }}</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Status') }}</th>
                        <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500 uppercase">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($prescriptions as $prescription)
                    <tr>
                        <td class="px-4 py-2 text-sm">
                            {{ $prescription->prescription_no }}
                        </td>
                        <td class="px-4 py-2 text-sm">
                            {{ $prescription->patient_name }}
                        </td>
                        <td class="px-4 py-2 text-sm">
                            {{ optional($prescription->doctor)->name ?? '-' }}
                        </td>
                        <td class="px-4 py-2 text-sm">
                            {{ optional($prescription->prescription_date)->format('Y-m-d') ?? $prescription->prescription_date }}
                        </td>
                        <td class="px-4 py-2 text-sm capitalize">
                            {{ $prescription->status }}
                        </td>
                        <td class="px-4 py-2 text-sm text-right">
                            <a href="{{ route('admin.prescription.show', $prescription) }}"
                                class="text-indigo-600 hover:text-indigo-800">{{ __('View') }}</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-sm text-gray-500">
                            {{ __('No prescriptions found.') }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $prescriptions->links() }}
        </div>
    </div>
</x-app-layout>


