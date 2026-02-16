<?php

namespace App\Modules\Ecommerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\EcommerceProduct;
use App\Modules\Pos\Models\Product;
use App\Modules\ProductManagement\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * Display eCommerce products (Main Store only)
     */
    public function index(Request $request)
    {
        // Get Main Store products (store_id is null or 1)
        $query = Product::where(function($q) {
            $q->whereNull('store_id')
              ->orWhere('store_id', 1);
        })
        ->where('is_active', true)
        ->with('ecommerceProduct')
        ->orderBy('name');

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('sku', 'like', '%' . $request->search . '%');
            });
        }

        $products = $query->paginate(20)->appends($request->query());

        return view('ecommerce::admin.products.index', compact('products'));
    }

    /**
     * Show edit form for eCommerce product
     */
    public function edit(Product $product)
    {
        // Ensure this is a Main Store product
        if ($product->store_id && $product->store_id != 1) {
            abort(403, 'Only Main Store products can be managed for eCommerce.');
        }

        $ecommerceProduct = $product->ecommerceProduct ?? new EcommerceProduct([
            'product_id' => $product->id,
            'is_active' => true,
        ]);

        // Get all active categories for dropdown
        $categories = Category::active()
            ->orderBy('name')
            ->get();

        return view('ecommerce::admin.products.edit', compact('product', 'ecommerceProduct', 'categories'));
    }

    /**
     * Update eCommerce product
     */
    public function update(Request $request, Product $product)
    {
        // Ensure this is a Main Store product
        if ($product->store_id && $product->store_id != 1) {
            abort(403, 'Only Main Store products can be managed for eCommerce.');
        }

        $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'image' => 'nullable|image|max:2048',
            'description' => 'nullable|string',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        // Update product category if provided
        if ($request->has('category_id')) {
            $product->category_id = $request->category_id;
            $product->save();
        }

        $ecommerceProduct = EcommerceProduct::firstOrNew(['product_id' => $product->id]);
        
        // Handle image upload
        if ($request->hasFile('image')) {
            // Delete old image
            if ($ecommerceProduct->image) {
                Storage::disk('public')->delete($ecommerceProduct->image);
            }
            
            $path = $request->file('image')->store('ecommerce/products', 'public');
            $ecommerceProduct->image = $path;
        }

        $ecommerceProduct->description = $request->description;
        $ecommerceProduct->is_featured = $request->has('is_featured');
        $ecommerceProduct->is_active = $request->has('is_active');
        $ecommerceProduct->sort_order = $request->sort_order ?? 0;
        $ecommerceProduct->save();

        return redirect()
            ->route('admin.ecommerce.products.index')
            ->with('success', 'Product updated successfully for eCommerce.');
    }
}

