<?php

namespace App\Modules\Ecommerce\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Order;
use App\Modules\Ecommerce\Models\OrderItem;
use App\Modules\Ecommerce\Mail\OrderStatusUpdateMail;
use App\Modules\Pos\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    /**
     * Display customer orders
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        
        $query = Order::where('user_id', $user->id);

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('order_status', $request->status);
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate(10);

        return view('ecommerce::customer.orders.index', compact('orders'));
    }

    /**
     * Show order details
     */
    public function show(Order $order)
    {
        // Ensure the order belongs to the authenticated customer
        if ($order->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this order.');
        }

        $order->load(['items', 'prescription', 'coupon']);

        return view('ecommerce::customer.orders.show', compact('order'));
    }

    /**
     * Cancel order (customer can only cancel pending or processing orders)
     */
    public function cancel(Request $request, Order $order)
    {
        // Ensure the order belongs to the authenticated customer
        if ($order->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this order.');
        }

        // Only allow cancellation of pending or processing orders
        if (!in_array($order->order_status, ['pending', 'processing'])) {
            return back()->with('error', 'This order cannot be cancelled. Only pending or processing orders can be cancelled.');
        }

        // If order is already cancelled
        if ($order->order_status === 'cancelled') {
            return back()->with('error', 'This order is already cancelled.');
        }

        DB::beginTransaction();
        try {
            // Restore stock for all items
            foreach ($order->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->increment('stock', $item->quantity);
                }
            }

            // Update order status
            $oldStatus = $order->order_status;
            $order->order_status = 'cancelled';
            $order->payment_status = $order->payment_status === 'paid' ? 'refunded' : 'cancelled';
            if ($request->has('cancellation_reason')) {
                $order->notes = ($order->notes ? $order->notes . "\n\n" : '') . 
                    'Cancellation Reason: ' . $request->cancellation_reason;
            }
            $order->save();

            // Send email notification
            try {
                Mail::to($order->customer_email)->send(new OrderStatusUpdateMail($order, $oldStatus));
            } catch (\Exception $e) {
                \Log::error('Failed to send cancellation email: ' . $e->getMessage());
            }

            DB::commit();

            return redirect()
                ->route('customer.orders.show', $order)
                ->with('success', 'Order cancelled successfully. Stock has been restored.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to cancel order: ' . $e->getMessage());
        }
    }
}

