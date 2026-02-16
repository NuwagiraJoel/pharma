<?php

namespace App\Modules\Ecommerce\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Order;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Show customer dashboard
     */
    public function index()
    {
        $user = auth()->user();
        
        // Get recent orders
        $recentOrders = Order::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Get order statistics
        $totalOrders = Order::where('user_id', $user->id)->count();
        $pendingOrders = Order::where('user_id', $user->id)
            ->where('order_status', 'pending')
            ->count();
        $completedOrders = Order::where('user_id', $user->id)
            ->where('order_status', 'delivered')
            ->count();
        $totalSpent = Order::where('user_id', $user->id)
            ->where('order_status', '!=', 'cancelled')
            ->sum('total');

        return view('ecommerce::customer.dashboard', compact(
            'recentOrders',
            'totalOrders',
            'pendingOrders',
            'completedOrders',
            'totalSpent'
        ));
    }
}

