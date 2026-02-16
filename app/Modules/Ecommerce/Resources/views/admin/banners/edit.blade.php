<x-app-layout>
    <x-slot name="header">
        {{ __('Edit Banner') }}
    </x-slot>

    <div class="space-y-6">
        <a href="{{ route('admin.ecommerce.banners.index') }}" class="text-blue-600 hover:underline">
            ← Back to Banners
        </a>

        <form method="POST" action="{{ route('admin.ecommerce.banners.update', $banner) }}" enctype="multipart/form-data" 
            class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Desktop Image (1920 × 600px)
                        </label>
                        @if($banner->image_path_desktop)
                        <div class="mb-2">
                            <img src="{{ \App\Helpers\AssetHelper::safeImage($banner->image_path_desktop) }}" alt="{{ $banner->title }}" 
                                class="w-64 h-32 object-cover rounded border border-gray-300 dark:border-gray-700">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Current Desktop Image</p>
                        </div>
                        @endif
                        <input type="file" name="image_desktop" accept="image/*" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Recommended: 1920 × 600px (3.2:1 ratio) - Leave empty to keep current</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Tablet Image (1200 × 400px)
                        </label>
                        @if($banner->image_path_tablet)
                        <div class="mb-2">
                            <img src="{{ \App\Helpers\AssetHelper::safeImage($banner->image_path_tablet) }}" alt="{{ $banner->title }}" 
                                class="w-64 h-32 object-cover rounded border border-gray-300 dark:border-gray-700">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Current Tablet Image</p>
                        </div>
                        @endif
                        <input type="file" name="image_tablet" accept="image/*" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Recommended: 1200 × 400px (3:1 ratio) - Leave empty to keep current</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Mobile Image (800 × 400px)
                        </label>
                        @if($banner->image_path_mobile)
                        <div class="mb-2">
                            <img src="{{ \App\Helpers\AssetHelper::safeImage($banner->image_path_mobile) }}" alt="{{ $banner->title }}" 
                                class="w-64 h-32 object-cover rounded border border-gray-300 dark:border-gray-700">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Current Mobile Image</p>
                        </div>
                        @endif
                        <input type="file" name="image_mobile" accept="image/*" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Recommended: 800 × 400px (2:1 ratio) - Leave empty to keep current</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Fallback Image (Optional)
                        </label>
                        @if($banner->image_path)
                        <div class="mb-2">
                            <img src="{{ \App\Helpers\AssetHelper::safeImage($banner->image_path) }}" alt="{{ $banner->title }}" 
                                class="w-64 h-32 object-cover rounded border border-gray-300 dark:border-gray-700">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Current Fallback Image</p>
                        </div>
                        @endif
                        <input type="file" name="image" accept="image/*" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Used if responsive images are not available - Leave empty to keep current</p>
                    </div>

                    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-3">
                        <p class="text-xs text-blue-800 dark:text-blue-200">
                            <strong>Note:</strong> The system will automatically use the appropriate image based on screen size. 
                            Desktop image is recommended for best results.
                        </p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Link URL (Optional)</label>
                    <input type="url" name="link_url" value="{{ old('link_url', $banner->link_url) }}" 
                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Position *</label>
                        <select name="position" required 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <option value="hero" {{ old('position', $banner->position) == 'hero' ? 'selected' : '' }}>Hero (Homepage)</option>
                            <option value="category" {{ old('position', $banner->position) == 'category' ? 'selected' : '' }}>Category Pages</option>
                            <option value="sidebar" {{ old('position', $banner->position) == 'sidebar' ? 'selected' : '' }}>Sidebar</option>
                            <option value="footer" {{ old('position', $banner->position) == 'footer' ? 'selected' : '' }}>Footer</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category (Optional)</label>
                        <select name="category_id" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <option value="">All Categories</option>
                            @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $banner->category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Start Date (Optional)</label>
                        <input type="date" name="start_date" value="{{ old('start_date', $banner->start_date?->format('Y-m-d')) }}" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">End Date (Optional)</label>
                        <input type="date" name="end_date" value="{{ old('end_date', $banner->end_date?->format('Y-m-d')) }}" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sort Order</label>
                        <input type="number" name="sort_order" value="{{ old('sort_order', $banner->sort_order) }}" min="0" 
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $banner->is_active) ? 'checked' : '' }} 
                        class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 dark:text-indigo-400">
                    <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Active</label>
                </div>

                <div class="flex gap-4">
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        Update Banner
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

