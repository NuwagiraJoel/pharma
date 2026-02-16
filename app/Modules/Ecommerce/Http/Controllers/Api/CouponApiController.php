<?php

namespace App\Modules\Ecommerce\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Coupon;
use Illuminate\Http\Request;

class CouponApiController extends Controller
{
    /**
     * Validate and apply coupon
     */
    public function validate(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'cart_total' => 'required|numeric|min:0',
            'product_ids' => 'nullable|array',
        ]);

        $coupon = Coupon::where('code', strtoupper($request->code))->first();

        if (!$coupon) {
            return response()->json([
                'valid' => false,
                'message' => 'Invalid coupon code.'
            ], 404);
        }

        $customerEmail = auth()->check() ? auth()->user()->email : ($request->customer_email ?? 'guest@example.com');
        $productIds = $request->product_ids ?? [];

        $validation = $coupon->canBeUsedBy($customerEmail, $request->cart_total, $productIds);

        if (!$validation['valid']) {
            return response()->json([
                'valid' => false,
                'message' => $validation['message']
            ], 400);
        }

        $discount = $coupon->calculateDiscount($request->cart_total);

        return response()->json([
            'valid' => true,
            'coupon' => [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'name' => $coupon->name,
                'type' => $coupon->type,
                'value' => $coupon->value,
            ],
            'discount' => $discount,
            'message' => 'Coupon applied successfully.'
        ]);
    }
}

