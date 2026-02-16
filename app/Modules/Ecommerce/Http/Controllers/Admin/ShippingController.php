<?php

namespace App\Modules\Ecommerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\ShippingRule;
use Illuminate\Http\Request;

class ShippingController extends Controller
{
    /**
     * Display shipping rules
     */
    public function index()
    {
        $rules = ShippingRule::orderBy('sort_order')->get();
        
        return view('ecommerce::admin.shipping.index', compact('rules'));
    }

    /**
     * Store new shipping rule
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'zone' => 'required|string|max:255',
            'base_cost' => 'required|numeric|min:0',
            'free_shipping_threshold' => 'nullable|numeric|min:0',
            'estimated_days' => 'required|integer|min:1',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        ShippingRule::create([
            'name' => $request->name,
            'zone' => $request->zone,
            'base_cost' => $request->base_cost,
            'free_shipping_threshold' => $request->free_shipping_threshold,
            'estimated_days' => $request->estimated_days,
            'is_active' => $request->has('is_active'),
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return redirect()
            ->route('admin.ecommerce.shipping.index')
            ->with('success', 'Shipping rule created successfully.');
    }

    /**
     * Update shipping rule
     */
    public function update(Request $request, ShippingRule $rule)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'zone' => 'required|string|max:255',
            'base_cost' => 'required|numeric|min:0',
            'free_shipping_threshold' => 'nullable|numeric|min:0',
            'estimated_days' => 'required|integer|min:1',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $rule->update([
            'name' => $request->name,
            'zone' => $request->zone,
            'base_cost' => $request->base_cost,
            'free_shipping_threshold' => $request->free_shipping_threshold,
            'estimated_days' => $request->estimated_days,
            'is_active' => $request->has('is_active'),
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return redirect()
            ->route('admin.ecommerce.shipping.index')
            ->with('success', 'Shipping rule updated successfully.');
    }

    /**
     * Delete shipping rule
     */
    public function destroy(ShippingRule $rule)
    {
        $rule->delete();

        return redirect()
            ->route('admin.ecommerce.shipping.index')
            ->with('success', 'Shipping rule deleted successfully.');
    }
}

