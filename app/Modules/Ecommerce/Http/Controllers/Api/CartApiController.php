<?php

namespace App\Modules\Ecommerce\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Product;
use Illuminate\Http\Request;

class CartApiController extends Controller
{
    /**
     * Get cart
     */
    public function index()
    {
        $cart = session('cart', []);
        $cartItems = [];
        $subtotal = 0;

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
                $subtotal += $itemTotal;
                
                $cartItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'price' => $product->price,
                    'quantity' => $item['quantity'],
                    'subtotal' => $itemTotal,
                    'stock' => $product->stock,
                ];
            }
        }

        return response()->json([
            'items' => $cartItems,
            'subtotal' => $subtotal,
            'count' => count($cartItems),
        ]);
    }

    /**
     * Add to cart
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
            return response()->json(['error' => 'Product not found'], 404);
        }

        if ($product->stock < $request->quantity) {
            return response()->json(['error' => 'Insufficient stock'], 400);
        }

        $cart = session('cart', []);
        $productId = $product->id;

        if (isset($cart[$productId])) {
            $newQuantity = $cart[$productId]['quantity'] + $request->quantity;
            if ($newQuantity > $product->stock) {
                return response()->json(['error' => 'Insufficient stock'], 400);
            }
            $cart[$productId]['quantity'] = $newQuantity;
        } else {
            $cart[$productId] = ['quantity' => $request->quantity];
        }

        session(['cart' => $cart]);

        return response()->json(['success' => true, 'message' => 'Added to cart']);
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
            return response()->json(['error' => 'Product not found'], 404);
        }

        if ($product->stock < $request->quantity) {
            return response()->json(['error' => 'Insufficient stock'], 400);
        }

        $cart = session('cart', []);
        if (isset($cart[$request->product_id])) {
            $cart[$request->product_id]['quantity'] = $request->quantity;
            session(['cart' => $cart]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Remove from cart
     */
    public function remove($productId)
    {
        $cart = session('cart', []);
        unset($cart[$productId]);
        session(['cart' => $cart]);

        return response()->json(['success' => true]);
    }

    /**
     * Clear cart
     */
    public function clear()
    {
        session(['cart' => []]);
        return response()->json(['success' => true]);
    }
}

