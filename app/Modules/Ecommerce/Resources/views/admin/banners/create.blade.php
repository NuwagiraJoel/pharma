<x-app-layout>
    <x-slot name="header">
        {{ __('Create Banner') }}
    </x-slot>

    <div class="space-y-6">
        <a href="{{ route('admin.ecommerce.banners.index') }}" class="text-blue-600 hover:underline">
            ← Back to Banners
        </a>

        <form method="POST" action="{{ route('admin.ecommerce.banners.store') }}" enctype="multipart/form-data" 
            class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            @csrf

            @if($errors->any())
            <div class="mb-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-4">
                <h3 class="text-sm font-medium text-red-800 dark:text-red-200 mb-2">Please fix the following errors:</h3>
                <ul class="list-disc list-inside text-sm text-red-700 dark:text-red-300 space-y-1">
                    @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if(session('warning_image_desktop') || session('warning_image_tablet') || session('warning_image_mobile') || session('warning_image'))
            <div class="mb-4 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4">
                <h3 class="text-sm font-medium text-yellow-800 dark:text-yellow-200 mb-2">
                    <i class="fas fa-exclamation-triangle mr-2"></i>Image Size Warning
                </h3>
                <ul class="list-disc list-inside text-sm text-yellow-700 dark:text-yellow-300 space-y-1">
                    @if(session('warning_image_desktop'))
                    <li>{{ session('warning_image_desktop') }}</li>
                    @endif
                    @if(session('warning_image_tablet'))
                    <li>{{ session('warning_image_tablet') }}</li>
                    @endif
                    @if(session('warning_image_mobile'))
                    <li>{{ session('warning_image_mobile') }}</li>
                    @endif
                    @if(session('warning_image'))
                    <li>{{ session('warning_image') }}</li>
                    @endif
                </ul>
            </div>
            @endif

            <div class="space-y-4">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Desktop Image (1920 × 600px) <span class="text-red-500">*</span>
                        </label>
                        <input type="file" name="image_desktop" accept="image/*" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white @error('image_desktop') border-red-500 @enderror">
                        @error('image_desktop')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @else
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Recommended: 1920 × 600px (3.2:1 ratio) - Max 5MB</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Tablet Image (1200 × 400px)
                        </label>
                        <input type="file" name="image_tablet" accept="image/*" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white @error('image_tablet') border-red-500 @enderror">
                        @error('image_tablet')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @else
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Recommended: 1200 × 400px (3:1 ratio) - Max 5MB</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Mobile Image (800 × 400px)
                        </label>
                        <input type="file" name="image_mobile" accept="image/*" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white @error('image_mobile') border-red-500 @enderror">
                        @error('image_mobile')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @else
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Recommended: 800 × 400px (2:1 ratio) - Max 5MB</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Fallback Image (Optional)
                        </label>
                        <input type="file" name="image" accept="image/*" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white @error('image') border-red-500 @enderror">
                        @error('image')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @else
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Used if responsive images are not available. Recommended: 1920 × 600px</p>
                        @enderror
                    </div>

                    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-3">
                        <p class="text-xs text-blue-800 dark:text-blue-200">
                            <strong>Note:</strong> At least one image (Desktop, Tablet, Mobile, or Fallback) must be uploaded. 
                            Desktop image is recommended for best results. The system will automatically use the appropriate image based on screen size.
                        </p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Link URL (Optional)</label>
                    <input type="url" name="link_url" value="{{ old('link_url') }}" 
                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Where the banner should link to when clicked</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Position *</label>
                        <select name="position" required 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <option value="hero" {{ old('position') == 'hero' ? 'selected' : '' }}>Hero (Homepage)</option>
                            <option value="category" {{ old('position') == 'category' ? 'selected' : '' }}>Category Pages</option>
                            <option value="sidebar" {{ old('position') == 'sidebar' ? 'selected' : '' }}>Sidebar</option>
                            <option value="footer" {{ old('position') == 'footer' ? 'selected' : '' }}>Footer</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category (Optional)</label>
                        <select name="category_id" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <option value="">All Categories</option>
                            @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Only show on specific category page</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Start Date (Optional)</label>
                        <input type="date" name="start_date" value="{{ old('start_date') }}" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">End Date (Optional)</label>
                        <input type="date" name="end_date" value="{{ old('end_date') }}" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sort Order</label>
                        <input type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} 
                        class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 dark:text-indigo-400">
                    <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Active</label>
                </div>

                <div class="flex gap-4">
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        Create Banner
                    </button>
                    <a href="{{ route('admin.ecommerce.banners.index') }}" 
                        class="px-6 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">
                        Cancel
                    </a>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>

