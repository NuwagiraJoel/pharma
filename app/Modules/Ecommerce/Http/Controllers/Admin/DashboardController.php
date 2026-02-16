<?php

namespace App\Modules\Ecommerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Order;
use App\Modules\Ecommerce\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Display eCommerce dashboard
     */
    public function index()
    {
        // Sales stats
        $todaySales = Order::whereDate('created_at', today())
            ->where('payment_status', 'paid')
            ->sum('total');
        
        $monthSales = Order::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('payment_status', 'paid')
            ->sum('total');
        
        $totalOrders = Order::count();
        $pendingOrders = Order::where('order_status', 'pending')->count();
        
        // Recent orders
        $recentOrders = Order::with('items')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        
        // Pending prescriptions
        $pendingPrescriptions = Prescription::pending()->count();
        
        // Sales chart data (last 7 days)
        $salesChart = Order::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total) as total')
            )
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->get();
        
        // Order status distribution
        $orderStatuses = Order::select('order_status', DB::raw('count(*) as count'))
            ->groupBy('order_status')
            ->pluck('count', 'order_status');
        
        return view('ecommerce::admin.dashboard.index', compact(
            'todaySales',
            'monthSales',
            'totalOrders',
            'pendingOrders',
            'recentOrders',
            'pendingPrescriptions',
            'salesChart',
            'orderStatuses'
        ));
    }
}

