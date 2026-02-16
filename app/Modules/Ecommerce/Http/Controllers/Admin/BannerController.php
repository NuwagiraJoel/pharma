<?php

namespace App\Modules\Ecommerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Banner;
use App\Modules\ProductManagement\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BannerController extends Controller
{
    /**
     * Display a listing of banners
     */
    public function index(Request $request)
    {
        $query = Banner::with('category');

        // Filter by position
        if ($request->has('position') && $request->position) {
            $query->where('position', $request->position);
        }

        // Filter by status
        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->active();
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $banners = $query->ordered()->paginate(20);

        return view('ecommerce::admin.banners.index', compact('banners'));
    }

    /**
     * Show the form for creating a new banner
     */
    public function create()
    {
        $categories = Category::active()->orderBy('name')->get();
        return view('ecommerce::admin.banners.create', compact('categories'));
    }

    /**
     * Store a newly created banner
     */
    public function store(Request $request)
    {
        $request->validate([
            'image' => 'nullable|image|max:5120', // Fallback image (optional)
            'image_desktop' => 'nullable|image|max:5120', // Desktop: 1920x600px
            'image_tablet' => 'nullable|image|max:5120', // Tablet: 1200x400px
            'image_mobile' => 'nullable|image|max:5120', // Mobile: 800x400px
            'link_url' => 'nullable|url|max:500',
            'position' => 'required|in:hero,category,sidebar,footer',
            'category_id' => 'nullable|exists:categories,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        // Check image dimensions and show warnings (but auto-resize instead of rejecting)
        $dimensionWarnings = [];
        
        if ($request->hasFile('image_desktop')) {
            $dimensions = getimagesize($request->file('image_desktop')->getPathname());
            if ($dimensions && ($dimensions[0] > 1920 || $dimensions[1] > 600)) {
                $dimensionWarnings['image_desktop'] = 'Desktop image dimensions should not exceed 1920 × 600px. Your image is ' . $dimensions[0] . ' × ' . $dimensions[1] . 'px. It will be automatically resized.';
            }
        }
        
        if ($request->hasFile('image_tablet')) {
            $dimensions = getimagesize($request->file('image_tablet')->getPathname());
            if ($dimensions && ($dimensions[0] > 1200 || $dimensions[1] > 400)) {
                $dimensionWarnings['image_tablet'] = 'Tablet image dimensions should not exceed 1200 × 400px. Your image is ' . $dimensions[0] . ' × ' . $dimensions[1] . 'px. It will be automatically resized.';
            }
        }
        
        if ($request->hasFile('image_mobile')) {
            $dimensions = getimagesize($request->file('image_mobile')->getPathname());
            if ($dimensions && ($dimensions[0] > 800 || $dimensions[1] > 400)) {
                $dimensionWarnings['image_mobile'] = 'Mobile image dimensions should not exceed 800 × 400px. Your image is ' . $dimensions[0] . ' × ' . $dimensions[1] . 'px. It will be automatically resized.';
            }
        }
        
        if ($request->hasFile('image')) {
            $dimensions = getimagesize($request->file('image')->getPathname());
            if ($dimensions && ($dimensions[0] > 1920 || $dimensions[1] > 600)) {
                $dimensionWarnings['image'] = 'Fallback image dimensions should not exceed 1920 × 600px. Your image is ' . $dimensions[0] . ' × ' . $dimensions[1] . 'px. It will be automatically resized.';
            }
        }

        // At least one image must be provided
        if (!$request->hasFile('image') && !$request->hasFile('image_desktop') && 
            !$request->hasFile('image_tablet') && !$request->hasFile('image_mobile')) {
            return back()->withErrors(['image' => 'At least one image (Desktop, Tablet, Mobile, or Fallback) must be uploaded.'])->withInput();
        }

        $data = [
            'title' => ucfirst($request->position) . ' Banner', // Auto-generate title from position
            'description' => null, // No description
            'link_url' => $request->link_url,
            'position' => $request->position,
            'category_id' => $request->category_id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_active' => $request->has('is_active'),
            'sort_order' => $request->sort_order ?? 0,
        ];

        // Handle image uploads with auto-resize
        try {
            if ($request->hasFile('image')) {
                $data['image_path'] = $request->file('image')->store('ecommerce/banners', 'public');
                // Auto-resize if needed (max 1920x600) - non-blocking
                try {
                    $fullPath = storage_path('app/public/' . $data['image_path']);
                    \App\Helpers\AssetHelper::resizeImage($fullPath, 1920, 600);
                } catch (\Exception $resizeError) {
                    \Log::warning('Image resize failed, but upload proceeding', [
                        'file' => $data['image_path'],
                        'error' => $resizeError->getMessage()
                    ]);
                }
            }
            if ($request->hasFile('image_desktop')) {
                $data['image_path_desktop'] = $request->file('image_desktop')->store('ecommerce/banners', 'public');
                // Auto-resize if needed (max 1920x600) - non-blocking
                try {
                    $fullPath = storage_path('app/public/' . $data['image_path_desktop']);
                    \App\Helpers\AssetHelper::resizeImage($fullPath, 1920, 600);
                } catch (\Exception $resizeError) {
                    \Log::warning('Image resize failed, but upload proceeding', [
                        'file' => $data['image_path_desktop'],
                        'error' => $resizeError->getMessage()
                    ]);
                }
                // Use desktop image as fallback for image_path if not set
                if (!isset($data['image_path'])) {
                    $data['image_path'] = $data['image_path_desktop'];
                }
            }
            if ($request->hasFile('image_tablet')) {
                $data['image_path_tablet'] = $request->file('image_tablet')->store('ecommerce/banners', 'public');
                // Auto-resize if needed (max 1200x400) - non-blocking
                try {
                    $fullPath = storage_path('app/public/' . $data['image_path_tablet']);
                    \App\Helpers\AssetHelper::resizeImage($fullPath, 1200, 400);
                } catch (\Exception $resizeError) {
                    \Log::warning('Image resize failed, but upload proceeding', [
                        'file' => $data['image_path_tablet'],
                        'error' => $resizeError->getMessage()
                    ]);
                }
                // Use tablet image as fallback for image_path if not set
                if (!isset($data['image_path'])) {
                    $data['image_path'] = $data['image_path_tablet'];
                }
            }
            if ($request->hasFile('image_mobile')) {
                $data['image_path_mobile'] = $request->file('image_mobile')->store('ecommerce/banners', 'public');
                // Auto-resize if needed (max 800x400) - non-blocking
                try {
                    $fullPath = storage_path('app/public/' . $data['image_path_mobile']);
                    \App\Helpers\AssetHelper::resizeImage($fullPath, 800, 400);
                } catch (\Exception $resizeError) {
                    \Log::warning('Image resize failed, but upload proceeding', [
                        'file' => $data['image_path_mobile'],
                        'error' => $resizeError->getMessage()
                    ]);
                }
                // Use mobile image as fallback for image_path if not set
                if (!isset($data['image_path'])) {
                    $data['image_path'] = $data['image_path_mobile'];
                }
            }

            // Ensure image_path is always set (required field)
            if (!isset($data['image_path'])) {
                \Log::error('Banner creation failed: No image_path set', ['data' => $data]);
                return back()->withErrors(['image' => 'Failed to upload image. Please try again.'])->withInput();
            }

            $banner = Banner::create($data);
            
            \Log::info('Banner created successfully', [
                'banner_id' => $banner->id,
                'title' => $banner->title,
                'position' => $banner->position,
                'image_path' => $banner->image_path
            ]);

            $redirect = redirect()
                ->route('admin.ecommerce.banners.index')
                ->with('success', 'Banner created successfully.');
            
            // Add warnings if any
            if (!empty($dimensionWarnings)) {
                foreach ($dimensionWarnings as $field => $warning) {
                    $redirect->with('warning_' . $field, $warning);
                }
            }

            return $redirect;
        } catch (\Exception $e) {
            \Log::error('Banner creation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $data
            ]);
            
            return back()
                ->withErrors(['error' => 'Failed to create banner: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Show the form for editing a banner
     */
    public function edit(Banner $banner)
    {
        $categories = Category::active()->orderBy('name')->get();
        return view('ecommerce::admin.banners.edit', compact('banner', 'categories'));
    }

    /**
     * Update the specified banner
     */
    public function update(Request $request, Banner $banner)
    {
        $request->validate([
            'image' => 'nullable|image|max:5120', // Fallback image
            'image_desktop' => 'nullable|image|max:5120', // Desktop: 1920x600px
            'image_tablet' => 'nullable|image|max:5120', // Tablet: 1200x400px
            'image_mobile' => 'nullable|image|max:5120', // Mobile: 800x400px
            'link_url' => 'nullable|url|max:500',
            'position' => 'required|in:hero,category,sidebar,footer',
            'category_id' => 'nullable|exists:categories,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        // Check image dimensions and show warnings (but auto-resize instead of rejecting)
        $dimensionWarnings = [];
        
        if ($request->hasFile('image_desktop')) {
            $dimensions = getimagesize($request->file('image_desktop')->getPathname());
            if ($dimensions && ($dimensions[0] > 1920 || $dimensions[1] > 600)) {
                $dimensionWarnings['image_desktop'] = 'Desktop image dimensions should not exceed 1920 × 600px. Your image is ' . $dimensions[0] . ' × ' . $dimensions[1] . 'px. It will be automatically resized.';
            }
        }
        
        if ($request->hasFile('image_tablet')) {
            $dimensions = getimagesize($request->file('image_tablet')->getPathname());
            if ($dimensions && ($dimensions[0] > 1200 || $dimensions[1] > 400)) {
                $dimensionWarnings['image_tablet'] = 'Tablet image dimensions should not exceed 1200 × 400px. Your image is ' . $dimensions[0] . ' × ' . $dimensions[1] . 'px. It will be automatically resized.';
            }
        }
        
        if ($request->hasFile('image_mobile')) {
            $dimensions = getimagesize($request->file('image_mobile')->getPathname());
            if ($dimensions && ($dimensions[0] > 800 || $dimensions[1] > 400)) {
                $dimensionWarnings['image_mobile'] = 'Mobile image dimensions should not exceed 800 × 400px. Your image is ' . $dimensions[0] . ' × ' . $dimensions[1] . 'px. It will be automatically resized.';
            }
        }
        
        if ($request->hasFile('image')) {
            $dimensions = getimagesize($request->file('image')->getPathname());
            if ($dimensions && ($dimensions[0] > 1920 || $dimensions[1] > 600)) {
                $dimensionWarnings['image'] = 'Fallback image dimensions should not exceed 1920 × 600px. Your image is ' . $dimensions[0] . ' × ' . $dimensions[1] . 'px. It will be automatically resized.';
            }
        }

        $data = [
            'title' => ucfirst($request->position) . ' Banner', // Auto-generate title from position
            'description' => null, // No description
            'link_url' => $request->link_url,
            'position' => $request->position,
            'category_id' => $request->category_id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_active' => $request->has('is_active'),
            'sort_order' => $request->sort_order ?? 0,
        ];

        // Handle image uploads - delete old images if new ones are uploaded
        if ($request->hasFile('image')) {
            if ($banner->image_path) {
                Storage::disk('public')->delete($banner->image_path);
            }
            $data['image_path'] = $request->file('image')->store('ecommerce/banners', 'public');
            // Auto-resize if needed (max 1920x600)
            $fullPath = storage_path('app/public/' . $data['image_path']);
            \App\Helpers\AssetHelper::resizeImage($fullPath, 1920, 600);
        }
        if ($request->hasFile('image_desktop')) {
            if ($banner->image_path_desktop) {
                Storage::disk('public')->delete($banner->image_path_desktop);
            }
            $data['image_path_desktop'] = $request->file('image_desktop')->store('ecommerce/banners', 'public');
            // Auto-resize if needed (max 1920x600)
            $fullPath = storage_path('app/public/' . $data['image_path_desktop']);
            \App\Helpers\AssetHelper::resizeImage($fullPath, 1920, 600);
            // Use desktop image as fallback for image_path if not set and banner doesn't have one
            if (!isset($data['image_path']) && !$banner->image_path) {
                $data['image_path'] = $data['image_path_desktop'];
            }
        }
        if ($request->hasFile('image_tablet')) {
            if ($banner->image_path_tablet) {
                Storage::disk('public')->delete($banner->image_path_tablet);
            }
            $data['image_path_tablet'] = $request->file('image_tablet')->store('ecommerce/banners', 'public');
            // Auto-resize if needed (max 1200x400)
            $fullPath = storage_path('app/public/' . $data['image_path_tablet']);
            \App\Helpers\AssetHelper::resizeImage($fullPath, 1200, 400);
            // Use tablet image as fallback for image_path if not set and banner doesn't have one
            if (!isset($data['image_path']) && !$banner->image_path) {
                $data['image_path'] = $data['image_path_tablet'];
            }
        }
        if ($request->hasFile('image_mobile')) {
            if ($banner->image_path_mobile) {
                Storage::disk('public')->delete($banner->image_path_mobile);
            }
            $data['image_path_mobile'] = $request->file('image_mobile')->store('ecommerce/banners', 'public');
            // Auto-resize if needed (max 800x400)
            $fullPath = storage_path('app/public/' . $data['image_path_mobile']);
            \App\Helpers\AssetHelper::resizeImage($fullPath, 800, 400);
            // Use mobile image as fallback for image_path if not set and banner doesn't have one
            if (!isset($data['image_path']) && !$banner->image_path) {
                $data['image_path'] = $data['image_path_mobile'];
            }
        }

        $banner->update($data);

        $redirect = redirect()
            ->route('admin.ecommerce.banners.index')
            ->with('success', 'Banner updated successfully.');
        
        // Add warnings if any
        if (!empty($dimensionWarnings)) {
            foreach ($dimensionWarnings as $field => $warning) {
                $redirect->with('warning_' . $field, $warning);
            }
        }

        return $redirect;
    }

    /**
     * Remove the specified banner
     */
    public function destroy(Banner $banner)
    {
        // Delete all images
        if ($banner->image_path) {
            Storage::disk('public')->delete($banner->image_path);
        }
        if ($banner->image_path_desktop) {
            Storage::disk('public')->delete($banner->image_path_desktop);
        }
        if ($banner->image_path_tablet) {
            Storage::disk('public')->delete($banner->image_path_tablet);
        }
        if ($banner->image_path_mobile) {
            Storage::disk('public')->delete($banner->image_path_mobile);
        }

        $banner->delete();

        return redirect()
            ->route('admin.ecommerce.banners.index')
            ->with('success', 'Banner deleted successfully.');
    }
}

