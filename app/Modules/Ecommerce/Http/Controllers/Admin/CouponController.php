<?php

namespace App\Modules\Ecommerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Coupon;
use App\Modules\Ecommerce\Models\CouponUsage;
use App\Modules\ProductManagement\Models\Category;
use App\Modules\Pos\Models\Product;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    /**
     * Display a listing of coupons
     */
    public function index(Request $request)
    {
        $query = Coupon::with('category');

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function($q) use ($request) {
                $q->where('code', 'like', '%' . $request->search . '%')
                  ->orWhere('name', 'like', '%' . $request->search . '%');
            });
        }

        // Filter by status
        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->active();
            } elseif ($request->status === 'expired') {
                $query->where('end_date', '<', now());
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $coupons = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('ecommerce::admin.coupons.index', compact('coupons'));
    }

    /**
     * Show the form for creating a new coupon
     */
    public function create()
    {
        $categories = Category::active()->orderBy('name')->get();
        $products = Product::where(function($q) {
            $q->whereNull('store_id')->orWhere('store_id', 1);
        })->where('is_active', true)->orderBy('name')->get();
        
        return view('ecommerce::admin.coupons.create', compact('categories', 'products'));
    }

    /**
     * Store a newly created coupon
     */
    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:ecommerce_coupons,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
            'minimum_purchase' => 'nullable|numeric|min:0',
            'maximum_discount' => 'nullable|numeric|min:0|required_if:type,percentage',
            'usage_limit' => 'nullable|integer|min:1',
            'per_customer_limit' => 'nullable|integer|min:1',
            'applicable_to' => 'required|in:all,category,product',
            'category_id' => 'nullable|required_if:applicable_to,category|exists:categories,id',
            'product_ids' => 'nullable|required_if:applicable_to,product|array',
            'product_ids.*' => 'exists:products,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'boolean',
        ]);

        Coupon::create([
            'code' => strtoupper($request->code),
            'name' => $request->name,
            'description' => $request->description,
            'type' => $request->type,
            'value' => $request->value,
            'minimum_purchase' => $request->minimum_purchase,
            'maximum_discount' => $request->maximum_discount,
            'usage_limit' => $request->usage_limit,
            'per_customer_limit' => $request->per_customer_limit,
            'applicable_to' => $request->applicable_to,
            'category_id' => $request->category_id,
            'product_ids' => $request->product_ids,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()
            ->route('admin.ecommerce.coupons.index')
            ->with('success', 'Coupon created successfully.');
    }

    /**
     * Show the form for editing a coupon
     */
    public function edit(Coupon $coupon)
    {
        $categories = Category::active()->orderBy('name')->get();
        $products = Product::where(function($q) {
            $q->whereNull('store_id')->orWhere('store_id', 1);
        })->where('is_active', true)->orderBy('name')->get();
        
        return view('ecommerce::admin.coupons.edit', compact('coupon', 'categories', 'products'));
    }

    /**
     * Update the specified coupon
     */
    public function update(Request $request, Coupon $coupon)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:ecommerce_coupons,code,' . $coupon->id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
            'minimum_purchase' => 'nullable|numeric|min:0',
            'maximum_discount' => 'nullable|numeric|min:0|required_if:type,percentage',
            'usage_limit' => 'nullable|integer|min:1',
            'per_customer_limit' => 'nullable|integer|min:1',
            'applicable_to' => 'required|in:all,category,product',
            'category_id' => 'nullable|required_if:applicable_to,category|exists:categories,id',
            'product_ids' => 'nullable|required_if:applicable_to,product|array',
            'product_ids.*' => 'exists:products,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'boolean',
        ]);

        $coupon->update([
            'code' => strtoupper($request->code),
            'name' => $request->name,
            'description' => $request->description,
            'type' => $request->type,
            'value' => $request->value,
            'minimum_purchase' => $request->minimum_purchase,
            'maximum_discount' => $request->maximum_discount,
            'usage_limit' => $request->usage_limit,
            'per_customer_limit' => $request->per_customer_limit,
            'applicable_to' => $request->applicable_to,
            'category_id' => $request->category_id,
            'product_ids' => $request->product_ids,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()
            ->route('admin.ecommerce.coupons.index')
            ->with('success', 'Coupon updated successfully.');
    }

    /**
     * Remove the specified coupon
     */
    public function destroy(Coupon $coupon)
    {
        $coupon->delete();

        return redirect()
            ->route('admin.ecommerce.coupons.index')
            ->with('success', 'Coupon deleted successfully.');
    }

    /**
     * Show coupon usage statistics
     */
    public function show(Coupon $coupon)
    {
        $usages = CouponUsage::where('coupon_id', $coupon->id)
            ->with(['order', 'user'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('ecommerce::admin.coupons.show', compact('coupon', 'usages'));
    }
}

