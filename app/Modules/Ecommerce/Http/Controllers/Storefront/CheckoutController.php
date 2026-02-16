<?php

namespace App\Modules\Ecommerce\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Order;
use App\Modules\Ecommerce\Models\OrderItem;
use App\Modules\Ecommerce\Models\Prescription;
use App\Modules\Ecommerce\Models\ShippingRule;
use App\Modules\Ecommerce\Models\Coupon;
use App\Modules\Ecommerce\Models\CouponUsage;
use App\Modules\Ecommerce\Mail\OrderConfirmationMail;
use App\Modules\Ecommerce\Services\PaymentGatewayService;
use App\Modules\Pos\Models\Product;
use App\Services\CentralizedSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class CheckoutController extends Controller
{
    /**
     * Display checkout page
     */
    public function index()
    {
        $cart = session('cart', []);
        
        if (empty($cart)) {
            return redirect()->route('cart.index')
                ->with('error', 'Your cart is empty.');
        }

        $cartItems = [];
        $subtotal = 0;

        foreach ($cart as $productId => $item) {
            $product = Product::where(function($q) {
                $q->whereNull('store_id')
                  ->orWhere('store_id', 1);
            })
            ->where('id', $productId)
            ->where('is_active', true)
            ->first();

            if ($product && $product->stock >= $item['quantity']) {
                $itemTotal = $product->price * $item['quantity'];
                $subtotal += $itemTotal;
                
                $cartItems[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'subtotal' => $itemTotal,
                ];
            } else {
                // Remove invalid items from cart (out of stock, inactive, or deleted)
                unset($cart[$productId]);
            }
        }

        // Save cleaned cart back to session
        session(['cart' => $cart]);
        session()->save();

        if (empty($cartItems)) {
            return redirect()->route('cart.index')
                ->with('error', 'No valid items in cart.');
        }

            // Get shipping rules
            $shippingRules = ShippingRule::active()->get();
            
            // Get payment gateways and filter by currency support
            $systemCurrency = strtoupper(\App\Models\Setting::get('currency', 'USD'));
            $paymentGateways = \App\Modules\Ecommerce\Models\PaymentSetting::enabled()
                ->get()
                ->filter(function($gateway) use ($systemCurrency) {
                    return $this->gatewaySupportsCurrency($gateway->gateway, $systemCurrency);
                });

            // Pre-fill customer information if logged in
            $customerData = [];
            if (auth()->check()) {
                $user = auth()->user();
                $customerData = [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone ?? '',
                ];
            }

        // Calculate shipping (default to 0 if no rule selected)
        $shippingCost = 0;

        // Calculate VAT and TAX/GST from Main PMS Settings
        $vatPercent = CentralizedSettingsService::getDefaultVAT();
        $taxPercent = CentralizedSettingsService::getDefaultGST();
        $vatAmount = ($subtotal * $vatPercent) / 100;
        $taxAmount = ($subtotal * $taxPercent) / 100;

        // Get applied coupon from session
        $appliedCoupon = null;
        $couponDiscount = 0;
        if (session('applied_coupon_code')) {
            $coupon = Coupon::where('code', session('applied_coupon_code'))->first();
            if ($coupon && $coupon->isValid()) {
                $productIds = collect($cartItems)->pluck('product.id')->toArray();
                $customerEmail = auth()->check() ? auth()->user()->email : 'guest@example.com';
                $validation = $coupon->canBeUsedBy($customerEmail, $subtotal, $productIds);
                
                if ($validation['valid']) {
                    $appliedCoupon = $coupon;
                    $couponDiscount = $coupon->calculateDiscount($subtotal);
                } else {
                    session()->forget('applied_coupon_code');
                }
            }
        }

            return response()
                ->view('ecommerce::storefront.checkout', compact(
                'cartItems',
                'subtotal',
                'shippingCost',
                'vatAmount',
                'taxAmount',
                'vatPercent',
                'taxPercent',
                'couponDiscount',
                'appliedCoupon',
                'shippingRules',
                'paymentGateways',
                'customerData'
            ))
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->header('Pragma', 'no-cache')
                ->header('Expires', '0');
    }

    /**
     * Process checkout
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:20',
            'shipping_address' => 'required|string',
            'shipping_city' => 'required|string|max:255',
            'shipping_state' => 'nullable|string|max:255',
            'shipping_postal_code' => 'nullable|string|max:20',
            'shipping_country' => 'required|string|max:255',
            'payment_method' => 'required|in:ssl_commerz,razorpay,paystack,stripe,cod,bkash,paytm',
            'shipping_rule_id' => 'nullable|exists:ecommerce_shipping_rules,id',
            'prescription_id' => 'nullable|exists:ecommerce_prescriptions,id',
        ]);

        $cart = session('cart', []);
        
        if (empty($cart)) {
            return back()->with('error', 'Your cart is empty.');
        }

        DB::beginTransaction();
        try {
            // Calculate totals
            $cartItems = [];
            $subtotal = 0;

            foreach ($cart as $productId => $item) {
                $product = Product::where(function($q) {
                    $q->whereNull('store_id')
                      ->orWhere('store_id', 1);
                })
                ->where('id', $productId)
                ->where('is_active', true)
                ->lockForUpdate() // Lock for stock check
                ->first();

                if (!$product) {
                    abort(404, "Product not found: {$productId}");
                }

                if ($product->stock < $item['quantity']) {
                    throw new \Exception("Insufficient stock for: {$product->name}. Available: {$product->stock}");
                }

                $itemTotal = $product->price * $item['quantity'];
                $subtotal += $itemTotal;
                
                $cartItems[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'subtotal' => $itemTotal,
                ];
            }

            // Calculate shipping
            $shippingCost = 0;
            if ($request->shipping_rule_id) {
                $shippingRule = ShippingRule::find($request->shipping_rule_id);
                if ($shippingRule) {
                    $shippingCost = $shippingRule->calculateCost($subtotal);
                }
            }

            // Calculate VAT and TAX/GST from Main PMS Settings
            $vatPercent = CentralizedSettingsService::getDefaultVAT();
            $taxPercent = CentralizedSettingsService::getDefaultGST();
            $vatAmount = ($subtotal * $vatPercent) / 100;
            $taxAmount = ($subtotal * $taxPercent) / 100;

            // Apply coupon if provided
            $couponDiscount = 0;
            $coupon = null;
            $couponId = null;
            $couponCode = null;

            // Get coupon code from request or session
            $couponCodeInput = $request->coupon_code ?? session('applied_coupon_code');
            
            if ($couponCodeInput) {
                $coupon = Coupon::where('code', strtoupper($couponCodeInput))->first();
                if ($coupon && $coupon->isValid()) {
                    $productIds = collect($cartItems)->pluck('product.id')->toArray();
                    $validation = $coupon->canBeUsedBy($request->customer_email, $subtotal, $productIds);
                    
                    if ($validation['valid']) {
                        $couponDiscount = $coupon->calculateDiscount($subtotal);
                        $couponId = $coupon->id;
                        $couponCode = $coupon->code;
                    }
                }
            }

            // Clear coupon from session after use
            session()->forget('applied_coupon_code');

            $total = $subtotal + $shippingCost + $vatAmount + $taxAmount - $couponDiscount;

            // Create order
            $order = Order::create([
                'user_id' => auth()->id(),
                'customer_name' => $request->customer_name,
                'customer_email' => $request->customer_email,
                'customer_phone' => $request->customer_phone,
                'shipping_address' => $request->shipping_address,
                'shipping_city' => $request->shipping_city,
                'shipping_state' => $request->shipping_state,
                'shipping_postal_code' => $request->shipping_postal_code,
                'shipping_country' => $request->shipping_country,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'vat_amount' => $vatAmount,
                'tax_amount' => $taxAmount,
                'discount' => $couponDiscount,
                'discount_amount' => $couponDiscount,
                'coupon_id' => $couponId,
                'coupon_code' => $couponCode,
                'total' => $total,
                'payment_method' => $request->payment_method,
                'payment_status' => $request->payment_method === 'cod' ? 'pending' : 'pending',
                'order_status' => 'pending',
                'prescription_id' => $request->prescription_id,
            ]);

            // Record coupon usage if coupon was applied
            if ($coupon && $couponDiscount > 0) {
                CouponUsage::create([
                    'coupon_id' => $coupon->id,
                    'order_id' => $order->id,
                    'user_id' => auth()->id(),
                    'customer_email' => $request->customer_email,
                    'discount_amount' => $couponDiscount,
                    'order_total' => $total,
                ]);

                // Increment coupon usage count
                $coupon->incrementUsage();
            }

            // Create order items and update stock
            foreach ($cartItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'product_sku' => $item['product']->sku,
                    'price' => $item['product']->price,
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                ]);

                // Deduct stock
                $item['product']->decrement('stock', $item['quantity']);
            }

            // Link prescription if provided
            if ($request->prescription_id) {
                Prescription::where('id', $request->prescription_id)
                    ->update(['order_id' => $order->id]);
            }

                DB::commit();

                // Send order confirmation email
                try {
                    Mail::to($request->customer_email)->send(new OrderConfirmationMail($order));
                } catch (\Exception $e) {
                    // Log error but don't fail the order
                    \Log::error('Failed to send order confirmation email: ' . $e->getMessage());
                }

                // Clear cart
                session(['cart' => []]);

            // Handle payment based on method
            if ($request->payment_method === 'cod') {
                return redirect()->route('checkout.success', $order)
                    ->with('success', 'Order placed successfully!');
            } else {
                // Redirect to payment gateway
                return $this->initiatePayment($order, $request->payment_method);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Apply coupon code
     */
    public function applyCoupon(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
        ]);

        $coupon = Coupon::where('code', strtoupper($request->code))->first();

        if (!$coupon) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid coupon code.'
            ], 404);
        }

        if (!$coupon->isValid()) {
            return response()->json([
                'success' => false,
                'message' => 'Coupon is not valid or has expired.'
            ], 400);
        }

        // Validate coupon against current cart
        $cart = session('cart', []);
        if (empty($cart)) {
            return response()->json([
                'success' => false,
                'message' => 'Your cart is empty. Add items to cart before applying coupon.'
            ], 400);
        }

        // Calculate cart total and get product IDs
        $cartItems = [];
        $subtotal = 0;
        $productIds = [];

        foreach ($cart as $productId => $item) {
            $product = Product::where(function($q) {
                $q->whereNull('store_id')
                  ->orWhere('store_id', 1);
            })
            ->where('id', $productId)
            ->where('is_active', true)
            ->first();

            if ($product && $product->stock >= $item['quantity']) {
                $itemTotal = $product->price * $item['quantity'];
                $subtotal += $itemTotal;
                $productIds[] = $product->id;
                
                $cartItems[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'subtotal' => $itemTotal,
                ];
            }
        }

        if (empty($cartItems)) {
            return response()->json([
                'success' => false,
                'message' => 'No valid items in cart.'
            ], 400);
        }

        // Get customer email
        $customerEmail = auth()->check() ? auth()->user()->email : ($request->customer_email ?? 'guest@example.com');

        // Validate coupon can be used
        $validation = $coupon->canBeUsedBy($customerEmail, $subtotal, $productIds);
        
        if (!$validation['valid']) {
            return response()->json([
                'success' => false,
                'message' => $validation['message']
            ], 400);
        }

        // Store in session for checkout
        session(['applied_coupon_code' => $coupon->code]);

        // Calculate discount for response
        $discount = $coupon->calculateDiscount($subtotal);

        return response()->json([
            'success' => true,
            'message' => 'Coupon applied successfully.',
            'coupon' => [
                'code' => $coupon->code,
                'name' => $coupon->name,
            ],
            'discount' => $discount
        ]);
    }

    /**
     * Remove applied coupon
     */
    public function removeCoupon()
    {
        session()->forget('applied_coupon_code');
        
        return response()->json([
            'success' => true,
            'message' => 'Coupon removed successfully.'
        ]);
    }

    /**
     * Upload prescription during checkout
     */
    public function uploadPrescription(Request $request)
    {
        $request->validate([
            'image' => 'required|image|max:5120', // 5MB max
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:20',
        ]);

        $path = $request->file('image')->store('ecommerce/prescriptions', 'public');

        $prescription = Prescription::create([
            'customer_name' => $request->customer_name,
            'customer_email' => $request->customer_email,
            'customer_phone' => $request->customer_phone,
            'image_path' => $path,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'prescription_id' => $prescription->id,
            'message' => 'Prescription uploaded successfully. Please wait for admin approval.',
        ]);
    }

    /**
     * Check if gateway supports the given currency
     */
    private function gatewaySupportsCurrency($gateway, $currency)
    {
        return \App\Modules\Ecommerce\Services\PaymentGatewayService::supportsCurrency($gateway, $currency);
    }

    /**
     * Initiate payment gateway
     */
    private function initiatePayment(Order $order, $gateway)
    {
        $paymentService = new PaymentGatewayService();

        try {
            switch ($gateway) {
                case 'ssl_commerz':
                    return $paymentService->initiateSSLCommerz($order);
                
                case 'razorpay':
                    return $paymentService->initiateRazorpay($order);
                
                case 'paystack':
                    return $paymentService->initiatePaystack($order);
                
                case 'stripe':
                    return $paymentService->initiateStripe($order);
                
                case 'bkash':
                    return $paymentService->initiateBkash($order);
                
                case 'paytm':
                    return $paymentService->initiatePaytm($order);
                
                default:
                    abort(422, 'Unsupported payment gateway.');
            }
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
            throw $e; // Re-throw HTTP exceptions
        } catch (\Exception $e) {
            \Log::error('Checkout error: ' . $e->getMessage(), [
                'order_id' => $order->id ?? null,
                'user_id' => auth()->id(),
            ]);
            return back()->with('error', 'An error occurred during checkout. Please try again.')->withInput();
        }
    }

    /**
     * Show checkout success page
     */
    public function success(Order $order)
    {
        return view('ecommerce::storefront.checkout-success', compact('order'));
    }
}
