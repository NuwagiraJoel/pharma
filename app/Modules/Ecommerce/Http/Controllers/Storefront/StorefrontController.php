<?php

namespace App\Modules\Ecommerce\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Product;
use App\Modules\Ecommerce\Models\EcommerceProduct;
use App\Modules\Ecommerce\Models\Banner;
use App\Modules\ProductManagement\Models\Category;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    /**
     * Display storefront homepage
     */
    public function index(Request $request)
    {
        // Get Main Store products only (store_id is null or 1)
        $query = Product::where(function($q) {
            $q->whereNull('store_id')
              ->orWhere('store_id', 1);
        })
        ->where('is_active', true)
        ->with(['ecommerceProduct', 'category']);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('sku', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        // Get featured products first, fallback to regular products
        $featuredProducts = Product::where(function($q) {
            $q->whereNull('store_id')
              ->orWhere('store_id', 1);
        })
        ->where('is_active', true)
        ->whereHas('ecommerceProduct', function($q) {
            $q->where('is_featured', true)
              ->where('is_active', true);
        })
        ->with(['ecommerceProduct', 'category'])
        ->limit(12)
        ->get();

        // If no featured products, get regular products
        if ($featuredProducts->isEmpty()) {
            $featuredProducts = Product::where(function($q) {
                $q->whereNull('store_id')
                  ->orWhere('store_id', 1);
            })
            ->where('is_active', true)
            ->whereHas('ecommerceProduct', function($q) {
                $q->where('is_active', true);
            })
            ->with(['ecommerceProduct', 'category'])
            ->limit(12)
            ->get();
        }

        $categories = Category::whereHas('products', function($q) {
            $q->where(function($query) {
                $query->whereNull('store_id')
                      ->orWhere('store_id', 1);
            })
            ->where('is_active', true);
        })
        ->withCount(['products' => function($q) {
            $q->where(function($query) {
                $query->whereNull('store_id')
                      ->orWhere('store_id', 1);
            })
            ->where('is_active', true);
        }])
        ->get();

        // Get all products for "All Products" section (paginated)
        $allProducts = Product::where(function($q) {
            $q->whereNull('store_id')
              ->orWhere('store_id', 1);
        })
        ->where('is_active', true)
        ->whereHas('ecommerceProduct', function($q) {
            $q->where('is_active', true);
        })
        ->with(['ecommerceProduct', 'category'])
        ->orderBy('created_at', 'desc')
        ->paginate(20);

        // Get active hero banners for homepage
        $heroBanners = Banner::active()
            ->byPosition('hero')
            ->whereNull('category_id')
            ->ordered()
            ->get();

        // Filter banners with valid image files
        if ($heroBanners->count() > 0) {
            $bannersWithValidFiles = $heroBanners->filter(function($banner) {
                $imagePaths = array_filter([
                    $banner->image_path_desktop,
                    $banner->image_path_tablet,
                    $banner->image_path_mobile,
                    $banner->image_path
                ]);
                
                foreach ($imagePaths as $path) {
                    $fullPath = storage_path('app/public/' . str_replace('/', DIRECTORY_SEPARATOR, $path));
                    if (file_exists($fullPath)) {
                        return true;
                    }
                }
                return false;
            });
            
            \Log::info('Hero banners found', [
                'total_hero_banners' => $heroBanners->count(),
                'banners_with_valid_files' => $bannersWithValidFiles->count(),
                'banners' => $heroBanners->map(function($b) {
                    $imagePaths = array_filter([
                        $b->image_path_desktop,
                        $b->image_path_tablet,
                        $b->image_path_mobile,
                        $b->image_path
                    ]);
                    
                    $validFiles = [];
                    foreach ($imagePaths as $path) {
                        $fullPath = storage_path('app/public/' . str_replace('/', DIRECTORY_SEPARATOR, $path));
                        $validFiles[$path] = file_exists($fullPath) ? 'EXISTS' : 'MISSING';
                    }
                    
                    return [
                        'id' => $b->id,
                        'title' => $b->title,
                        'image_path' => $b->image_path,
                        'image_path_desktop' => $b->image_path_desktop,
                        'image_path_tablet' => $b->image_path_tablet,
                        'image_path_mobile' => $b->image_path_mobile,
                        'file_status' => $validFiles,
                    ];
                })->toArray()
            ]);
        } else {
            \Log::info('No hero banners found', [
                'total_banners' => Banner::count(),
                'active_banners' => Banner::active()->count(),
                'hero_banners' => Banner::byPosition('hero')->count(),
            ]);
        }

        return view('ecommerce::storefront.index', compact('featuredProducts', 'categories', 'heroBanners', 'allProducts'));
    }

    /**
     * Show single product
     */
    public function product(Product $product)
    {
        // Ensure this is a Main Store product
        if ($product->store_id && $product->store_id != 1) {
            abort(404);
        }

        if (!$product->is_active) {
            abort(404);
        }

        $product->load(['ecommerceProduct', 'category', 'batches']);
        
        // Get related products
        $relatedProducts = Product::where(function($q) {
            $q->whereNull('store_id')
              ->orWhere('store_id', 1);
        })
        ->where('is_active', true)
        ->where('id', '!=', $product->id)
        ->where('category_id', $product->category_id)
        ->with('ecommerceProduct')
        ->limit(4)
        ->get();

        return view('ecommerce::storefront.product', compact('product', 'relatedProducts'));
    }

    /**
     * Show category products
     */
    public function category(Request $request, Category $category)
    {
        $query = Product::where(function($q) {
            $q->whereNull('store_id')
              ->orWhere('store_id', 1);
        })
        ->where('is_active', true)
        ->where('category_id', $category->id)
        ->with(['ecommerceProduct', 'category']);

        // Price filter
        if ($request->has('min_price') && $request->min_price) {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->has('max_price') && $request->max_price) {
            $query->where('price', '<=', $request->max_price);
        }

        // Stock filter
        if ($request->has('stock_status')) {
            if ($request->stock_status === 'in_stock') {
                $query->where('stock', '>', 0);
            } elseif ($request->stock_status === 'out_of_stock') {
                $query->where('stock', '<=', 0);
            }
        }

        // Search within category
        if ($request->has('search') && $request->search) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('sku', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        $sortBy = $request->get('sort', 'name');
        $sortOrder = $request->get('order', 'asc');
        
        switch ($sortBy) {
            case 'price_low':
                $query->orderBy('price', 'asc');
                break;
            case 'price_high':
                $query->orderBy('price', 'desc');
                break;
            case 'name':
                $query->orderBy('name', $sortOrder);
                break;
            case 'newest':
                $query->orderBy('created_at', 'desc');
                break;
            case 'stock':
                $query->orderBy('stock', 'desc');
                break;
            default:
                $query->orderBy('name', 'asc');
        }

        $products = $query->paginate(20)->appends($request->query());

        // Get min and max prices for filter range
        $priceRange = Product::where(function($q) {
            $q->whereNull('store_id')
              ->orWhere('store_id', 1);
        })
        ->where('is_active', true)
        ->where('category_id', $category->id)
        ->selectRaw('MIN(price) as min_price, MAX(price) as max_price')
        ->first();

        // Get category-specific banners
        $categoryBanners = Banner::active()
            ->byPosition('category')
            ->where(function($q) use ($category) {
                $q->whereNull('category_id')
                  ->orWhere('category_id', $category->id);
            })
            ->ordered()
            ->get();

        return view('ecommerce::storefront.category', compact('category', 'products', 'categoryBanners', 'priceRange'));
    }

    /**
     * Display return policy page
     */
    public function returnPolicy()
    {
        $returnPolicyContent = \App\Modules\Ecommerce\Models\EcommerceSetting::get('return_policy_content', '');
        $storeName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care');
        
        return view('ecommerce::storefront.return-policy', compact('returnPolicyContent', 'storeName'));
    }

    /**
     * Display About Us page
     */
    public function aboutUs()
    {
        $aboutUsContent = \App\Modules\Ecommerce\Models\EcommerceSetting::get('about_us_content', '');
        $storeName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care');
        
        return view('ecommerce::storefront.about-us', compact('aboutUsContent', 'storeName'));
    }

    /**
     * Display Shipping & Delivery page
     */
    public function shippingDelivery()
    {
        $shippingContent = \App\Modules\Ecommerce\Models\EcommerceSetting::get('shipping_delivery_content', '');
        $storeName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care');
        
        return view('ecommerce::storefront.shipping-delivery', compact('shippingContent', 'storeName'));
    }

    /**
     * Display FAQ page
     */
    public function faq()
    {
        $faqContent = \App\Modules\Ecommerce\Models\EcommerceSetting::get('faq_content', '');
        $storeName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care');
        
        return view('ecommerce::storefront.faq', compact('faqContent', 'storeName'));
    }

    /**
     * Display Privacy Policy page
     */
    public function privacyPolicy()
    {
        $privacyContent = \App\Modules\Ecommerce\Models\EcommerceSetting::get('privacy_policy_content', '');
        $storeName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care');
        
        return view('ecommerce::storefront.privacy-policy', compact('privacyContent', 'storeName'));
    }

    /**
     * Display Terms of Service page
     */
    public function termsOfService()
    {
        $termsContent = \App\Modules\Ecommerce\Models\EcommerceSetting::get('terms_of_service_content', '');
        $storeName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care');
        
        return view('ecommerce::storefront.terms-of-service', compact('termsContent', 'storeName'));
    }

    /**
     * Display Licensing Info page
     */
    public function licensingInfo()
    {
        $licensingContent = \App\Modules\Ecommerce\Models\EcommerceSetting::get('licensing_info_content', '');
        $storeName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care');
        
        return view('ecommerce::storefront.licensing-info', compact('licensingContent', 'storeName'));
    }
}

