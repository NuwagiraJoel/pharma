<?php

namespace App\Modules\Ecommerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Order;
use App\Modules\Ecommerce\Models\OrderItem;
use App\Modules\Ecommerce\Models\Coupon;
use App\Modules\Ecommerce\Models\CouponUsage;
use App\Modules\Pos\Models\Product;
use App\Helpers\SvgChartHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;

class ReportController extends Controller
{
    /**
     * Reports Dashboard
     */
    public function index()
    {
        // Quick stats
        $todaySales = Order::whereDate('created_at', today())
            ->where('payment_status', 'paid')
            ->sum('total');
        
        $monthSales = Order::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('payment_status', 'paid')
            ->sum('total');
        
        $totalOrders = Order::count();
        $pendingOrders = Order::where('order_status', 'pending')->count();
        
        // Get currency symbol
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        
        return view('ecommerce::admin.reports.index', compact(
            'todaySales',
            'monthSales',
            'totalOrders',
            'pendingOrders',
            'currencySymbol'
        ));
    }

    /**
     * Sales & Revenue Report
     */
    public function sales(Request $request)
    {
        $query = Order::with(['items', 'coupon']);
        
        // Date range filter
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        $period = $request->get('period', 'custom');
        
        // Auto-set dates based on period
        if ($period === 'today') {
            $dateFrom = now()->format('Y-m-d');
            $dateTo = now()->format('Y-m-d');
        } elseif ($period === 'week') {
            $dateFrom = now()->startOfWeek()->format('Y-m-d');
            $dateTo = now()->endOfWeek()->format('Y-m-d');
        } elseif ($period === 'month') {
            $dateFrom = now()->startOfMonth()->format('Y-m-d');
            $dateTo = now()->endOfMonth()->format('Y-m-d');
        } elseif ($period === 'year') {
            $dateFrom = now()->startOfYear()->format('Y-m-d');
            $dateTo = now()->endOfYear()->format('Y-m-d');
        }
        
        $query->whereBetween('created_at', [
            Carbon::parse($dateFrom)->startOfDay(),
            Carbon::parse($dateTo)->endOfDay()
        ]);
        
        // Payment status filter
        if ($request->has('payment_status') && $request->payment_status) {
            $query->where('payment_status', $request->payment_status);
        }
        
        // Order status filter
        if ($request->has('order_status') && $request->order_status) {
            $query->where('order_status', $request->order_status);
        }
        
        $orders = $query->latest()->paginate(50)->appends($request->query());
        
        // Summary statistics
        $summaryQuery = Order::whereBetween('created_at', [
            Carbon::parse($dateFrom)->startOfDay(),
            Carbon::parse($dateTo)->endOfDay()
        ]);
        
        if ($request->has('payment_status') && $request->payment_status) {
            $summaryQuery->where('payment_status', $request->payment_status);
        }
        
        if ($request->has('order_status') && $request->order_status) {
            $summaryQuery->where('order_status', $request->order_status);
        }
        
        $summary = [
            'total_orders' => $summaryQuery->count(),
            'total_revenue' => $summaryQuery->where('payment_status', 'paid')->sum('total'),
            'total_items' => OrderItem::whereHas('order', function ($q) use ($dateFrom, $dateTo, $request) {
                $q->whereBetween('created_at', [
                    Carbon::parse($dateFrom)->startOfDay(),
                    Carbon::parse($dateTo)->endOfDay()
                ]);
                if ($request->has('payment_status') && $request->payment_status) {
                    $q->where('payment_status', $request->payment_status);
                }
                if ($request->has('order_status') && $request->order_status) {
                    $q->where('order_status', $request->order_status);
                }
            })->sum('quantity'),
            'total_discount' => $summaryQuery->sum('discount_amount'),
            'total_shipping' => $summaryQuery->sum('shipping_cost'),
            'total_vat' => $summaryQuery->sum('vat_amount'),
            'total_tax' => $summaryQuery->sum('tax_amount'),
        ];
        
        // Sales chart data (daily breakdown)
        $salesChartQuery = Order::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as orders'),
                DB::raw('SUM(total) as revenue')
            )
            ->whereBetween('created_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay()
            ]);
        
        // Apply payment status filter if provided
        if ($request->has('payment_status') && $request->payment_status) {
            $salesChartQuery->where('payment_status', $request->payment_status);
        } else {
            // Default to paid orders for chart
            $salesChartQuery->where('payment_status', 'paid');
        }
        
        // Apply order status filter if provided
        if ($request->has('order_status') && $request->order_status) {
            $salesChartQuery->where('order_status', $request->order_status);
        }
        
        $salesChart = $salesChartQuery->groupBy('date')
            ->orderBy('date')
            ->get();
        
        // Get currency symbol
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        
        // Generate SVG chart
        $chartSvg = '';
        try {
            if ($salesChart->count() > 0) {
                $revenueData = $salesChart->map(function($item) {
                    // Handle both object and array access
                    $revenue = is_object($item) ? ($item->revenue ?? 0) : ($item['revenue'] ?? 0);
                    return floatval($revenue);
                })->toArray();
                
                $ordersData = $salesChart->map(function($item) {
                    // Handle both object and array access
                    $orders = is_object($item) ? ($item->orders ?? 0) : ($item['orders'] ?? 0);
                    return intval($orders);
                })->toArray();
                
                // Ensure we have valid data
                if (!empty($revenueData) || !empty($ordersData)) {
                    $chartData = [
                        [
                            'label' => 'Revenue',
                            'data' => $revenueData,
                            'fill' => true,
                        ],
                        [
                            'label' => 'Orders',
                            'data' => $ordersData,
                            'fill' => true,
                        ],
                    ];
                    
                    $chartLabels = $salesChart->map(function($item) {
                        // Handle both object and array access
                        $date = is_object($item) ? ($item->date ?? null) : ($item['date'] ?? null);
                        return $date ? Carbon::parse($date)->format('M d') : '';
                    })->filter()->toArray();
                    
                    $chartSvg = SvgChartHelper::lineChart($chartData, [
                        'width' => 800,
                        'height' => 400,
                        'labels' => $chartLabels,
                        'colors' => ['#3B82F6', '#22C55E'],
                        'legend' => ['Revenue (' . $currencySymbol . ')', 'Orders'],
                        'currencySymbol' => $currencySymbol,
                        'backgroundColor' => 'white',
                        'textColor' => '#374151',
                        'gridColor' => '#E5E7EB',
                    ]);
                }
            }
        } catch (\Exception $e) {
            // Log error but don't break the page
            \Log::error('Error generating sales chart: ' . $e->getMessage());
            $chartSvg = '';
        }
        
        return view('ecommerce::admin.reports.sales', compact(
            'orders',
            'summary',
            'dateFrom',
            'dateTo',
            'period',
            'salesChart',
            'currencySymbol',
            'chartSvg'
        ));
    }

    /**
     * Product Performance Report
     */
    public function products(Request $request)
    {
        // Date range filter
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        $period = $request->get('period', 'custom');
        
        // Auto-set dates
        if ($period === 'today') {
            $dateFrom = now()->format('Y-m-d');
            $dateTo = now()->format('Y-m-d');
        } elseif ($period === 'week') {
            $dateFrom = now()->startOfWeek()->format('Y-m-d');
            $dateTo = now()->endOfWeek()->format('Y-m-d');
        } elseif ($period === 'month') {
            $dateFrom = now()->startOfMonth()->format('Y-m-d');
            $dateTo = now()->endOfMonth()->format('Y-m-d');
        } elseif ($period === 'year') {
            $dateFrom = now()->startOfYear()->format('Y-m-d');
            $dateTo = now()->endOfYear()->format('Y-m-d');
        }
        
        // Get product performance
        $products = Product::where(function($q) {
                $q->whereNull('store_id')
                  ->orWhere('store_id', 1);
            })
            ->where('is_active', true)
            ->with('category')
            ->get()
            ->map(function ($product) use ($dateFrom, $dateTo) {
                $orderItems = OrderItem::where('product_id', $product->id)
                    ->whereHas('order', function ($q) use ($dateFrom, $dateTo) {
                        $q->where('payment_status', 'paid')
                          ->whereBetween('created_at', [
                              Carbon::parse($dateFrom)->startOfDay(),
                              Carbon::parse($dateTo)->endOfDay()
                          ]);
                    })
                    ->get();
                
                $product->total_quantity = $orderItems->sum('quantity');
                $product->total_revenue = $orderItems->sum('subtotal');
                $product->order_count = $orderItems->groupBy('order_id')->count();
                $product->average_order_value = $product->order_count > 0 
                    ? $product->total_revenue / $product->order_count 
                    : 0;
                
                return $product;
            })
            ->filter(function ($product) {
                return $product->total_quantity > 0;
            })
            ->sortByDesc('total_revenue')
            ->values();
        
        // Paginate manually
        $perPage = 50;
        $currentPage = $request->get('page', 1);
        $items = $products->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $paginatedProducts = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $products->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        
        // Summary
        $summary = [
            'total_products_sold' => $products->count(),
            'total_quantity' => $products->sum('total_quantity'),
            'total_revenue' => $products->sum('total_revenue'),
            'top_product' => $products->first(),
        ];
        
        // Get currency symbol
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        
        return view('ecommerce::admin.reports.products', compact(
            'paginatedProducts',
            'summary',
            'dateFrom',
            'dateTo',
            'period',
            'currencySymbol'
        ));
    }

    /**
     * Customer Analytics Report
     */
    public function customers(Request $request)
    {
        // Date range filter
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        $period = $request->get('period', 'custom');
        
        // Auto-set dates
        if ($period === 'today') {
            $dateFrom = now()->format('Y-m-d');
            $dateTo = now()->format('Y-m-d');
        } elseif ($period === 'week') {
            $dateFrom = now()->startOfWeek()->format('Y-m-d');
            $dateTo = now()->endOfWeek()->format('Y-m-d');
        } elseif ($period === 'month') {
            $dateFrom = now()->startOfMonth()->format('Y-m-d');
            $dateTo = now()->endOfMonth()->format('Y-m-d');
        } elseif ($period === 'year') {
            $dateFrom = now()->startOfYear()->format('Y-m-d');
            $dateTo = now()->endOfYear()->format('Y-m-d');
        }
        
        // Get customer analytics
        $customers = Order::select(
                'customer_email',
                'customer_name',
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(total) as total_spent'),
                DB::raw('AVG(total) as average_order_value'),
                DB::raw('MIN(created_at) as first_order_date'),
                DB::raw('MAX(created_at) as last_order_date')
            )
            ->whereBetween('created_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay()
            ])
            ->where('payment_status', 'paid')
            ->groupBy('customer_email', 'customer_name')
            ->orderByDesc('total_spent')
            ->paginate(50)
            ->appends($request->query());
        
        // Summary
        $summary = [
            'total_customers' => $customers->total(),
            'total_revenue' => Order::whereBetween('created_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay()
            ])
            ->where('payment_status', 'paid')
            ->sum('total'),
            'average_order_value' => Order::whereBetween('created_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay()
            ])
            ->where('payment_status', 'paid')
            ->avg('total'),
            'repeat_customers' => Order::select('customer_email')
                ->whereBetween('created_at', [
                    Carbon::parse($dateFrom)->startOfDay(),
                    Carbon::parse($dateTo)->endOfDay()
                ])
                ->where('payment_status', 'paid')
                ->groupBy('customer_email')
                ->havingRaw('COUNT(*) > 1')
                ->get()
                ->count(),
        ];
        
        // Get currency symbol
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        
        return view('ecommerce::admin.reports.customers', compact(
            'customers',
            'summary',
            'dateFrom',
            'dateTo',
            'period',
            'currencySymbol'
        ));
    }

    /**
     * Payment Method Report
     */
    public function payments(Request $request)
    {
        // Date range filter
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        $period = $request->get('period', 'custom');
        
        // Auto-set dates
        if ($period === 'today') {
            $dateFrom = now()->format('Y-m-d');
            $dateTo = now()->format('Y-m-d');
        } elseif ($period === 'week') {
            $dateFrom = now()->startOfWeek()->format('Y-m-d');
            $dateTo = now()->endOfWeek()->format('Y-m-d');
        } elseif ($period === 'month') {
            $dateFrom = now()->startOfMonth()->format('Y-m-d');
            $dateTo = now()->endOfMonth()->format('Y-m-d');
        } elseif ($period === 'year') {
            $dateFrom = now()->startOfYear()->format('Y-m-d');
            $dateTo = now()->endOfYear()->format('Y-m-d');
        }
        
        // Get payment method statistics
        $paymentMethods = Order::select(
                'payment_method',
                'payment_status',
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(total) as total_amount'),
                DB::raw('AVG(total) as average_amount')
            )
            ->whereBetween('created_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay()
            ])
            ->groupBy('payment_method', 'payment_status')
            ->get()
            ->groupBy('payment_method')
            ->map(function ($group) {
                return [
                    'method' => $group->first()->payment_method,
                    'total_orders' => $group->sum('order_count'),
                    'total_amount' => $group->sum('total_amount'),
                    'average_amount' => $group->avg('average_amount'),
                    'by_status' => $group->mapWithKeys(function ($item) {
                        return [$item->payment_status => [
                            'count' => $item->order_count,
                            'amount' => $item->total_amount,
                        ]];
                    }),
                ];
            })
            ->sortByDesc('total_amount')
            ->values();
        
        // Summary
        $summary = [
            'total_orders' => Order::whereBetween('created_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay()
            ])->count(),
            'total_revenue' => Order::whereBetween('created_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay()
            ])
            ->where('payment_status', 'paid')
            ->sum('total'),
            'successful_payments' => Order::whereBetween('created_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay()
            ])
            ->where('payment_status', 'paid')
            ->count(),
            'failed_payments' => Order::whereBetween('created_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay()
            ])
            ->where('payment_status', 'failed')
            ->count(),
        ];
        
        // Get currency symbol
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        
        // Generate SVG chart
        $chartSvg = '';
        try {
            if ($paymentMethods->count() > 0) {
                $chartData = $paymentMethods->map(function($method) {
                    return [
                        'label' => ucfirst(str_replace('_', ' ', $method['method'])),
                        'value' => floatval($method['total_amount'] ?? 0),
                    ];
                })->filter(function($item) {
                    return $item['value'] > 0; // Only include methods with actual payments
                })->values()->toArray();
                
                if (!empty($chartData)) {
                    $chartSvg = SvgChartHelper::doughnutChart($chartData, [
                        'width' => 600,
                        'height' => 500,
                        'colors' => ['#3B82F6', '#22C55E', '#EAB308', '#EF4444', '#A855F7', '#EC4899', '#FB923C', '#0EA5E9'],
                        'currencySymbol' => $currencySymbol,
                        'backgroundColor' => 'white',
                        'textColor' => '#374151',
                        'textColorLight' => '#6B7280',
                    ]);
                }
            }
        } catch (\Exception $e) {
            // Log error but don't break the page
            \Log::error('Error generating payment chart: ' . $e->getMessage());
            $chartSvg = '';
        }
        
        return view('ecommerce::admin.reports.payments', compact(
            'paymentMethods',
            'summary',
            'dateFrom',
            'dateTo',
            'period',
            'currencySymbol',
            'chartSvg'
        ));
    }

    /**
     * Coupon Usage Report
     */
    public function coupons(Request $request)
    {
        // Date range filter
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        $period = $request->get('period', 'custom');
        
        // Auto-set dates
        if ($period === 'today') {
            $dateFrom = now()->format('Y-m-d');
            $dateTo = now()->format('Y-m-d');
        } elseif ($period === 'week') {
            $dateFrom = now()->startOfWeek()->format('Y-m-d');
            $dateTo = now()->endOfWeek()->format('Y-m-d');
        } elseif ($period === 'month') {
            $dateFrom = now()->startOfMonth()->format('Y-m-d');
            $dateTo = now()->endOfMonth()->format('Y-m-d');
        } elseif ($period === 'year') {
            $dateFrom = now()->startOfYear()->format('Y-m-d');
            $dateTo = now()->endOfYear()->format('Y-m-d');
        }
        
        // Get coupon usage statistics
        $coupons = Coupon::with('usages')
            ->get()
            ->map(function ($coupon) use ($dateFrom, $dateTo) {
                $usages = CouponUsage::where('coupon_id', $coupon->id)
                    ->whereBetween('created_at', [
                        Carbon::parse($dateFrom)->startOfDay(),
                        Carbon::parse($dateTo)->endOfDay()
                    ])
                    ->get();
                
                $coupon->usage_count = $usages->count();
                $coupon->total_discount = $usages->sum('discount_amount');
                $coupon->total_revenue = $usages->sum('order_total');
                $coupon->average_order_value = $usages->count() > 0 
                    ? $usages->avg('order_total') 
                    : 0;
                
                return $coupon;
            })
            ->filter(function ($coupon) {
                return $coupon->usage_count > 0;
            })
            ->sortByDesc('total_discount')
            ->values();
        
        // Paginate manually
        $perPage = 50;
        $currentPage = $request->get('page', 1);
        $items = $coupons->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $paginatedCoupons = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $coupons->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        
        // Summary
        $summary = [
            'total_coupons_used' => $coupons->count(),
            'total_usage_count' => $coupons->sum('usage_count'),
            'total_discount_given' => $coupons->sum('total_discount'),
            'total_revenue' => $coupons->sum('total_revenue'),
            'average_discount_per_order' => $coupons->sum('usage_count') > 0
                ? $coupons->sum('total_discount') / $coupons->sum('usage_count')
                : 0,
        ];
        
        // Get currency symbol
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        
        return view('ecommerce::admin.reports.coupons', compact(
            'paginatedCoupons',
            'summary',
            'dateFrom',
            'dateTo',
            'period',
            'currencySymbol'
        ));
    }

    /**
     * Export Sales Report
     */
    public function salesExport(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        
        $orders = Order::with(['items', 'coupon'])
            ->whereBetween('created_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay()
            ])
            ->get();
        
        $filename = 'Ecommerce-Sales-Report-' . $dateFrom . '-to-' . $dateTo . '.xlsx';
        
        return Excel::download(new \App\Modules\Ecommerce\Exports\OrderExport($orders), $filename);
    }
}

