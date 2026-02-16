<?php

namespace App\Modules\Ecommerce\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Order;
use Illuminate\Http\Request;

class OrderApiController extends Controller
{
    /**
     * Get user orders
     */
    public function index(Request $request)
    {
        $orders = Order::where('user_id', auth()->id())
            ->with('items')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($orders);
    }

    /**
     * Get single order
     */
    public function show(Order $order)
    {
        // Ensure user owns this order
        if ($order->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $order->load(['items.product', 'prescription']);

        return response()->json($order);
    }
}

