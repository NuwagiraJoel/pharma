<?php

namespace App\Modules\Ecommerce\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Product;
use App\Modules\Ecommerce\Models\EcommerceProduct;
use Illuminate\Http\Request;

class ProductApiController extends Controller
{
    /**
     * Get products (Main Store only)
     */
    public function index(Request $request)
    {
        $query = Product::where(function($q) {
            $q->whereNull('store_id')
              ->orWhere('store_id', 1);
        })
        ->where('is_active', true)
        ->with(['ecommerceProduct', 'category']);

        // Search
        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('sku', 'like', '%' . $request->search . '%');
            });
        }

        // Category filter
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Featured filter
        if ($request->has('featured') && $request->featured) {
            $query->whereHas('ecommerceProduct', function($q) {
                $q->where('is_featured', true)
                  ->where('is_active', true);
            });
        }

        $products = $query->paginate($request->get('per_page', 20));

        return response()->json($products);
    }

    /**
     * Get single product
     */
    public function show(Product $product)
    {
        // Ensure Main Store product
        if ($product->store_id && $product->store_id != 1) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        if (!$product->is_active) {
            return response()->json(['error' => 'Product not available'], 404);
        }

        $product->load(['ecommerceProduct', 'category', 'batches']);

        return response()->json($product);
    }

    /**
     * Get categories
     */
    public function categories()
    {
        $categories = \App\Modules\ProductManagement\Models\Category::whereHas('products', function($q) {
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

        return response()->json($categories);
    }

    /**
     * Check product stock
     */
    public function checkStock(Product $product)
    {
        // Ensure Main Store product
        if ($product->store_id && $product->store_id != 1) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        return response()->json([
            'product_id' => $product->id,
            'stock' => $product->stock,
            'is_available' => $product->stock > 0 && $product->is_active,
        ]);
    }
}

