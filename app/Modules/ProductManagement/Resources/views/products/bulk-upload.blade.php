<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    {{ __('Bulk Upload Products') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Import multiple products at once using a guided CSV workflow.') }}
                </p>
            </div>
            <a href="{{ route('admin.products.index') }}"
                class="inline-flex items-center px-3 py-2 text-sm rounded-md bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-700">
                {{ __('Back to Products') }}
            </a>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6">
        <!-- Clear instructions -->
        <div
            class="bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 border border-blue-100 dark:border-blue-800 rounded-xl p-6 md:p-8 shadow-sm">
            <h3 class="text-lg font-semibold text-blue-900 dark:text-blue-100 mb-4">
                {{ __('How bulk upload works') }}
            </h3>
            <div class="space-y-4">
                <div class="grid md:grid-cols-2 gap-4 text-sm text-blue-900 dark:text-blue-100">
                    <ol class="list-decimal list-inside space-y-2">
                        <li>{{ __('Click the "Download Template" button to get the sample CSV file.') }}</li>
                        <li>{{ __('Open it in Excel, Google Sheets, or any spreadsheet editor.') }}</li>
                        <li>{{ __('Fill in one row per product, following the example rows.') }}</li>
                        <li>{{ __('Save the file as CSV (comma‑separated values).') }}</li>
                    </ol>
                    <ol class="list-decimal list-inside space-y-2" start="5">
                        <li>{{ __('Return to this page and choose your CSV file below.') }}</li>
                        <li>{{ __('Click "Upload Products". Each row will be validated before saving.') }}</li>
                        <li>{{ __('A summary will tell you how many products were created and which rows (if any) had
                            errors.') }}</li>
                    </ol>
                </div>
                <div class="bg-blue-100 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-800 rounded-lg p-4 text-sm">
                    <p class="font-semibold text-blue-900 dark:text-blue-100 mb-2">{{ __('Required Fields (*):') }}</p>
                    <p class="text-blue-800 dark:text-blue-200">
                        {{ __('Name, Unit Type, Price (Selling Price), Purchase Price, Stock, Batch No, and Expiry Date are mandatory. All other fields are optional.') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Template + upload card -->
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl p-6 md:p-8 space-y-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                        {{ __('Template & upload') }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        {{ __('Columns: Name*, Category, SKU, Barcode, Strength, Unit Type*, Price*, Purchase Price*, Stock*,
                        Batch No*, Expiry Date*, Vendor, Description') }}
                        <br>
                        <span class="text-red-500 font-medium">{{ __('* Required fields') }}</span>
                    </p>
                </div>
                <a href="{{ route('admin.products.bulk-upload.template') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-md text-sm font-medium bg-gray-900 text-white hover:bg-gray-700 dark:bg-gray-100 dark:text-gray-900 dark:hover:bg-gray-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    {{ __('Download Template') }}
                </a>
            </div>

            @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 text-sm rounded-md px-4 py-3">
                {{ session('success') }}
            </div>
            @endif

            @if(session('warning'))
            <div
                class="bg-yellow-50 border border-yellow-200 text-yellow-800 text-sm rounded-md px-4 py-3 whitespace-pre-line">
                {{ session('warning') }}
            </div>
            @endif

            @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-800 text-sm rounded-md px-4 py-3">
                {{ session('error') }}
            </div>
            @endif

            <form method="POST" action="{{ route('admin.products.bulk-upload.store') }}" enctype="multipart/form-data"
                class="space-y-5">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">
                        {{ __('CSV file') }} <span class="text-red-500">*</span>
                    </label>
                    <div
                        class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-dashed rounded-lg border-gray-300 dark:border-gray-600 hover:border-blue-500 dark:hover:border-blue-400 transition-colors">
                        <div class="space-y-1 text-center">
                            <svg class="mx-auto h-10 w-10 text-gray-400" stroke="currentColor" fill="none"
                                viewBox="0 0 48 48">
                                <path
                                    d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <div class="flex text-sm text-gray-600 dark:text-gray-400 justify-center">
                                <label for="file-upload"
                                    class="relative cursor-pointer rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                    <span>{{ __('Choose a file') }}</span>
                                    <input id="file-upload" name="file" type="file" accept=".csv,.txt,.xlsx,.xls"
                                        required class="sr-only"
                                        onchange="document.getElementById('file-name').textContent = this.files[0]?.name || '{{ __('No file chosen') }}'">
                                </label>
                                <p class="pl-1">{{ __('or drag and drop') }}</p>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ __('CSV, TXT, XLSX, XLS up to 10MB') }}
                            </p>
                            <p id="file-name" class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                                {{ __('No file chosen') }}
                            </p>
                        </div>
                    </div>
                    @error('file')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('admin.products.index') }}"
                        class="px-4 py-2 text-sm rounded-md border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2 text-sm font-semibold rounded-md bg-blue-600 text-white hover:bg-blue-700 shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                        {{ __('Upload Products') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>