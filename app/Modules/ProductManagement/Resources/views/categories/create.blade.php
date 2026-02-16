<x-app-layout>
    <x-slot name="header">
        {{ __('Create Category') }}
    </x-slot>

    <div class="space-y-6">
        <a href="{{ route('admin.products.categories.index') }}" class="text-blue-600 hover:underline dark:text-blue-400">
            ← Back to Categories
        </a>

        <form method="POST" action="{{ route('admin.products.categories.store') }}" enctype="multipart/form-data" 
            class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            @csrf

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required 
                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                    <textarea name="description" rows="3" 
                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Icon (Font Awesome Class)</label>
                    <input type="text" name="icon" value="{{ old('icon') }}" 
                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white"
                        placeholder="fa-pills">
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">e.g., fa-pills, fa-heartbeat, fa-capsules</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category Image</label>
                        <input type="file" name="image" accept="image/*" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Recommended: 200x200px square image</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Banner Image</label>
                        <input type="file" name="banner_image" accept="image/*" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Recommended: 1200x300px banner for category pages</p>
                    </div>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} 
                        class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 dark:text-indigo-400">
                    <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Active</label>
                </div>

                <div class="flex gap-4">
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        Create Category
                    </button>
                    <a href="{{ route('admin.products.categories.index') }}" 
                        class="px-6 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">
                        Cancel
                    </a>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>

