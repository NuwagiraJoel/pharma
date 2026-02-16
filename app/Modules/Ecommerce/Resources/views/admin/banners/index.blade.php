@php
use Illuminate\Support\Str;
@endphp

<x-app-layout>
    <x-slot name="header">
        {{ __('Banner Management') }}
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-4">
            <p class="text-sm text-green-800 dark:text-green-200">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            </p>
        </div>
        @endif

        @if(session('warning_image_desktop') || session('warning_image_tablet') || session('warning_image_mobile') || session('warning_image'))
        <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4">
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

        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Banners</h2>
            <a href="{{ route('admin.ecommerce.banners.create') }}" 
                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i>Add New Banner
            </a>
        </div>

        <!-- Filters -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
            <form method="GET" action="{{ route('admin.ecommerce.banners.index') }}" class="flex gap-4">
                <select name="position" class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                    <option value="">All Positions</option>
                    <option value="hero" {{ request('position') == 'hero' ? 'selected' : '' }}>Hero</option>
                    <option value="category" {{ request('position') == 'category' ? 'selected' : '' }}>Category</option>
                    <option value="sidebar" {{ request('position') == 'sidebar' ? 'selected' : '' }}>Sidebar</option>
                    <option value="footer" {{ request('position') == 'footer' ? 'selected' : '' }}>Footer</option>
                </select>
                <select name="status" class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
                <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">Filter</button>
                <a href="{{ route('admin.ecommerce.banners.index') }}" class="px-4 py-2 bg-gray-400 text-white rounded-md hover:bg-gray-500">Clear</a>
            </form>
        </div>

        <!-- Banners List -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Image</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Title</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Position</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Category</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Clicks</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse($banners as $banner)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    // Show the best available image (desktop > tablet > mobile > fallback)
                                    $previewImage = $banner->image_path_desktop ?? 
                                                   $banner->image_path_tablet ?? 
                                                   $banner->image_path_mobile ?? 
                                                   $banner->image_path;
                                @endphp
                                @if($previewImage)
                                <img src="{{ \App\Helpers\AssetHelper::safeImage($previewImage) }}" alt="{{ $banner->title }}" 
                                    class="w-20 h-12 object-cover rounded"
                                    onerror="this.src='{{ asset('images/products/default-medicine.png') }}';">
                                @else
                                <div class="w-20 h-12 bg-gray-200 rounded flex items-center justify-center">
                                    <span class="text-xs text-gray-400">No image</span>
                                </div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $banner->position ? ucfirst($banner->position) . ' Banner' : 'Banner' }}</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Image Only</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                    {{ ucfirst($banner->position) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $banner->category->name ?? 'All Categories' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $banner->click_count }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($banner->is_active)
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">Active</span>
                                @else
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200">Inactive</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.ecommerce.banners.edit', $banner) }}" 
                                        class="inline-flex items-center px-3 py-1.5 bg-blue-600 text-white text-xs font-semibold rounded-md hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 transition-colors"
                                        title="Edit Banner">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </a>
                                    <form action="{{ route('admin.ecommerce.banners.destroy', $banner) }}" method="POST" class="inline" 
                                        onsubmit="return confirm('Are you sure you want to delete this banner? This action cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                            class="inline-flex items-center px-3 py-1.5 bg-red-600 text-white text-xs font-semibold rounded-md hover:bg-red-700 dark:bg-red-500 dark:hover:bg-red-600 transition-colors"
                                            title="Delete Banner">
                                            <i class="fas fa-trash mr-1"></i>Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">
                                No banners found. <a href="{{ route('admin.ecommerce.banners.create') }}" class="text-blue-600 hover:underline">Create one</a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($banners->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $banners->links() }}
            </div>
            @endif
        </div>
    </div>
</x-app-layout>

