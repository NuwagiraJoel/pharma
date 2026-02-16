<?php

namespace App\Modules\Ecommerce\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Product;
use App\Services\CentralizedSettingsService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Display cart
     */
    public function index()
    {
        $cart = session('cart', []);
        $cartItems = [];
        $total = 0;

        foreach ($cart as $productId => $item) {
            $product = Product::where(function($q) {
                $q->whereNull('store_id')
                  ->orWhere('store_id', 1);
            })
            ->where('id', $productId)
            ->where('is_active', true)
            ->with('ecommerceProduct')
            ->first();

            if ($product && $product->stock >= $item['quantity']) {
                $itemTotal = $product->price * $item['quantity'];
                $total += $itemTotal;
                
                $cartItems[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'subtotal' => $itemTotal,
                ];
            } else {
                // Remove invalid items from cart
                unset($cart[$productId]);
            }
        }

        session(['cart' => $cart]);
        session()->save();

        // Calculate VAT and TAX/GST from Main PMS Settings
        $vatPercent = CentralizedSettingsService::getDefaultVAT();
        $taxPercent = CentralizedSettingsService::getDefaultGST();
        $vatAmount = ($total * $vatPercent) / 100;
        $taxAmount = ($total * $taxPercent) / 100;

        return response()
            ->view('ecommerce::storefront.cart', compact('cartItems', 'total', 'vatAmount', 'taxAmount', 'vatPercent', 'taxPercent'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Add item to cart
     */
    public function add(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $product = Product::where(function($q) {
            $q->whereNull('store_id')
              ->orWhere('store_id', 1);
        })
        ->where('id', $request->product_id)
        ->where('is_active', true)
        ->first();

        if (!$product) {
            return back()->with('error', 'Product not found or not available.');
        }

        // Check stock
        if ($product->stock < $request->quantity) {
            return back()->with('error', 'Insufficient stock available.');
        }

        $cart = session('cart', []);
        $productId = $product->id;

        if (isset($cart[$productId])) {
            $newQuantity = $cart[$productId]['quantity'] + $request->quantity;
            if ($newQuantity > $product->stock) {
                return back()->with('error', 'Insufficient stock available.');
            }
            $cart[$productId]['quantity'] = $newQuantity;
        } else {
            $cart[$productId] = [
                'quantity' => $request->quantity,
            ];
        }

        session(['cart' => $cart]);
        session()->save();

        return back()->with('success', 'Product added to cart.');
    }

    /**
     * Update cart item
     */
    public function update(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $product = Product::where(function($q) {
            $q->whereNull('store_id')
              ->orWhere('store_id', 1);
        })
        ->where('id', $request->product_id)
        ->where('is_active', true)
        ->first();

        if (!$product) {
            return response()->json(['error' => 'Product not found.'], 404);
        }

        if ($product->stock < $request->quantity) {
            return response()->json(['error' => 'Insufficient stock.'], 400);
        }

        $cart = session('cart', []);
        if (isset($cart[$request->product_id])) {
            $cart[$request->product_id]['quantity'] = $request->quantity;
            session(['cart' => $cart]);
            session()->save();
        }

        return response()->json(['success' => true]);
    }

    /**
     * Remove item from cart
     */
    public function remove($productId)
    {
        $cart = session('cart', []);
        unset($cart[$productId]);
        session(['cart' => $cart]);
        session()->save();

        return back()->with('success', 'Item removed from cart.');
    }

    /**
     * Clear cart
     */
    public function clear()
    {
        session(['cart' => []]);
        session()->save();
        return back()->with('success', 'Cart cleared.');
    }
}
