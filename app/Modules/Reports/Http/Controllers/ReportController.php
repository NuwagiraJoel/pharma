<?php

/**
 * Medicine Care - Pharmacy Management System
 * * This file is part of the Medicine Care PMS project.
 *
 * @package    MedicineCare
 * @author     Masud Hossen <https://codecanyon.net/user/ayaantec>
 * @copyright  2025 Masud Hossen (ayaantec)
 * @license    Envato Market Regular/Extended License
 * @version    2.0.0
 * @link       https://codecanyon.net/user/ayaantec
 */

namespace App\Modules\Reports\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Sale;
use App\Modules\Pos\Models\SaleItem;
use App\Modules\Pos\Models\Product;
use App\Modules\Pos\Models\ProductBatch;
use App\Modules\Purchase\Models\Purchase;
use App\Modules\Purchase\Models\Vendor;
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
        // Quick stats - POS Sales
        $todaySales = Sale::whereDate('created_at', today())
            ->where('status', 'completed')
            ->sum('grand_total');

        $monthSales = Sale::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('status', 'completed')
            ->sum('grand_total');

        // Add Ecommerce sales to totals
        if (class_exists(\App\Modules\Ecommerce\Models\Order::class)) {
            $todayEcommerceSales = \App\Modules\Ecommerce\Models\Order::whereDate('created_at', today())
                ->where('payment_status', 'paid')
                ->sum('total');
            
            $monthEcommerceSales = \App\Modules\Ecommerce\Models\Order::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->where('payment_status', 'paid')
                ->sum('total');
            
            $todaySales += $todayEcommerceSales;
            $monthSales += $monthEcommerceSales;
        }

        $lowStockProducts = Product::whereRaw('stock <= low_stock_threshold')
            ->where('is_active', true)
            ->count();

        $expiringSoon = ProductBatch::whereDate('expiry_date', '>=', now())
            ->whereDate('expiry_date', '<=', now()->addDays(30))
            ->where('stock', '>', 0)
            ->count();

        return view('reports::index', compact('todaySales', 'monthSales', 'lowStockProducts', 'expiringSoon'));
    }

    /**
     * Sales Report
     */
    public function sales(Request $request)
    {
        $query = Sale::with(['items.product', 'items.batch'])
            ->where('status', 'completed');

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

        $sales = $query->latest()->paginate(50);

        // Get Ecommerce orders for the same date range
        $ecommerceOrdersCount = 0;
        $ecommerceTotalAmount = 0;
        $ecommerceTotalItems = 0;
        
        if (class_exists(\App\Modules\Ecommerce\Models\Order::class)) {
            $ecommerceQuery = \App\Modules\Ecommerce\Models\Order::where('payment_status', 'paid')
                ->whereBetween('created_at', [
                    Carbon::parse($dateFrom)->startOfDay(),
                    Carbon::parse($dateTo)->endOfDay()
                ]);
            
            $ecommerceOrdersCount = $ecommerceQuery->count();
            $ecommerceTotalAmount = $ecommerceQuery->sum('total');
            
            // Count items from Ecommerce orders
            if (class_exists(\App\Modules\Ecommerce\Models\OrderItem::class)) {
                $ecommerceTotalItems = \App\Modules\Ecommerce\Models\OrderItem::whereHas('order', function ($q) use ($dateFrom, $dateTo) {
                    $q->where('payment_status', 'paid')
                      ->whereBetween('created_at', [
                          Carbon::parse($dateFrom)->startOfDay(),
                          Carbon::parse($dateTo)->endOfDay()
                      ]);
                })->sum('quantity');
            }
        }

        // Summary (includes both POS Sales and Ecommerce Orders)
        $summary = [
            'total_sales' => $sales->total() + $ecommerceOrdersCount,
            'total_amount' => $query->sum('grand_total') + $ecommerceTotalAmount,
            'total_items' => SaleItem::whereHas('sale', function ($q) use ($dateFrom, $dateTo) {
                $q->whereBetween('created_at', [
                    Carbon::parse($dateFrom)->startOfDay(),
                    Carbon::parse($dateTo)->endOfDay()
                ])->where('status', 'completed');
            })->sum('quantity') + $ecommerceTotalItems,
            'pos_sales_count' => $sales->total(),
            'pos_sales_amount' => $query->sum('grand_total'),
            'ecommerce_orders_count' => $ecommerceOrdersCount,
            'ecommerce_orders_amount' => $ecommerceTotalAmount,
        ];

        // Get currency symbol for display
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);

        return view('reports::sales', compact('sales', 'summary', 'dateFrom', 'dateTo', 'period', 'currencySymbol'));
    }

    /**
     * Export Sales Report
     */
    public function salesExport(Request $request)
    {
        // Similar logic to sales() but export to Excel
        // Implementation can be added later with Maatwebsite Excel
        return redirect()->back()->with('info', 'Export feature coming soon');
    }

    /**
     * Purchase Report
     */
    public function purchases(Request $request)
    {
        $query = Purchase::with(['vendor', 'items.product']);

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

        $query->whereBetween('purchase_date', [
            Carbon::parse($dateFrom)->startOfDay(),
            Carbon::parse($dateTo)->endOfDay()
        ]);

        // Vendor filter
        if ($request->has('vendor_id') && $request->vendor_id) {
            $query->where('vendor_id', $request->vendor_id);
        }

        $purchases = $query->latest('purchase_date')->paginate(50);

        // Summary
        $summaryQuery = Purchase::whereBetween('purchase_date', [
            Carbon::parse($dateFrom)->startOfDay(),
            Carbon::parse($dateTo)->endOfDay()
        ]);

        if ($request->has('vendor_id') && $request->vendor_id) {
            $summaryQuery->where('vendor_id', $request->vendor_id);
        }

        $summary = [
            'total_purchases' => $purchases->total(),
            'total_amount' => $summaryQuery->sum('grand_total'),
            'total_items' => \App\Modules\Purchase\Models\PurchaseItem::whereHas('purchase', function ($q) use ($dateFrom, $dateTo, $request) {
                $q->whereBetween('purchase_date', [
                    Carbon::parse($dateFrom)->startOfDay(),
                    Carbon::parse($dateTo)->endOfDay()
                ]);
                if ($request->has('vendor_id') && $request->vendor_id) {
                    $q->where('vendor_id', $request->vendor_id);
                }
            })->sum('quantity'),
        ];

        $vendors = Vendor::active()->get();

        return view('reports::purchases', compact('purchases', 'summary', 'dateFrom', 'dateTo', 'period', 'vendors'));
    }

    /**
     * Export Purchase Report
     */
    public function purchasesExport(Request $request)
    {
        return redirect()->back()->with('info', 'Export feature coming soon');
    }

    /**
     * Batch Stock Report
     */
    public function batchStock(Request $request)
    {
        $query = ProductBatch::with('product.category')
            ->where('stock', '>', 0);

        // Product filter
        if ($request->has('product_id') && $request->product_id) {
            $query->where('product_id', $request->product_id);
        }

        // Expiry filter
        if ($request->has('expiry_status')) {
            $today = now();
            if ($request->expiry_status === 'expired') {
                $query->whereDate('expiry_date', '<', $today);
            } elseif ($request->expiry_status === 'near_expiry') {
                $warningDays = (int) \App\Models\Setting::where('key', 'expiry_warning_days')
                    ->value('value') ?? 60;
                $query->whereDate('expiry_date', '>=', $today)
                    ->whereDate('expiry_date', '<=', $today->copy()->addDays($warningDays));
            } elseif ($request->expiry_status === 'valid') {
                $warningDays = (int) \App\Models\Setting::where('key', 'expiry_warning_days')
                    ->value('value') ?? 60;
                $query->whereDate('expiry_date', '>', $today->copy()->addDays($warningDays));
            }
        }

        $batches = $query->orderBy('expiry_date')->paginate(50);

        $products = Product::active()->get();

        return view('reports::batch-stock', compact('batches', 'products'));
    }

    /**
     * Expiry Report
     */
    public function expiry(Request $request)
    {
        $today = now();
        $warningDays = (int) \App\Models\Setting::where('key', 'expiry_warning_days')
            ->value('value') ?? 60;

        $query = ProductBatch::with('product.category')
            ->where('stock', '>', 0);

        // Expiry status filter
        if ($request->has('status')) {
            if ($request->status === 'expired') {
                $query->whereDate('expiry_date', '<', $today);
            } elseif ($request->status === 'near_expiry') {
                $query->whereDate('expiry_date', '>=', $today)
                    ->whereDate('expiry_date', '<=', $today->copy()->addDays($warningDays));
            } elseif ($request->status === 'valid') {
                $query->whereDate('expiry_date', '>', $today->copy()->addDays($warningDays));
            }
        } else {
            // Default: show expired and near expiry
            $query->where(function ($q) use ($today, $warningDays) {
                $q->whereDate('expiry_date', '<', $today)
                    ->orWhereBetween('expiry_date', [
                        $today,
                        $today->copy()->addDays($warningDays)
                    ]);
            });
        }

        $batches = $query->orderBy('expiry_date')->paginate(50);

        // Summary
        $summary = [
            'expired' => ProductBatch::whereDate('expiry_date', '<', $today)
                ->where('stock', '>', 0)
                ->count(),
            'near_expiry' => ProductBatch::whereDate('expiry_date', '>=', $today)
                ->whereDate('expiry_date', '<=', $today->copy()->addDays($warningDays))
                ->where('stock', '>', 0)
                ->count(),
            'total_value' => $query->get()->sum(function ($batch) {
                return $batch->stock * ($batch->product->purchase_price ?? 0);
            }),
        ];

        return view('reports::expiry', compact('batches', 'summary', 'warningDays'));
    }

    /**
     * Low Stock Report
     */
    public function lowStock(Request $request)
    {
        $query = Product::with('category')
            ->whereRaw('stock <= low_stock_threshold')
            ->where('is_active', true);

        // Category filter
        if ($request->has('category_id') && $request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->orderBy('stock')->paginate(50);

        $categories = \App\Modules\ProductManagement\Models\Category::active()->get();

        return view('reports::low-stock', compact('products', 'categories'));
    }

    /**
     * Refund & Void Report
     */
    public function refunds(Request $request)
    {
        $query = Sale::with(['items.product', 'items.batch']);

        // Status filter
        if ($request->has('type')) {
            if ($request->type === 'voided') {
                $query->where('status', 'voided');
            } elseif ($request->type === 'refunded') {
                $query->where('status', 'refunded');
            } elseif ($request->type === 'partially_refunded') {
                $query->where('status', 'partially_refunded');
            }
        } else {
            $query->whereIn('status', ['voided', 'refunded', 'partially_refunded']);
        }

        // Date range filter
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));

        $query->whereBetween('created_at', [
            Carbon::parse($dateFrom)->startOfDay(),
            Carbon::parse($dateTo)->endOfDay()
        ]);

        $sales = $query->latest()->paginate(50);

        // Summary
        $summary = [
            'voided' => Sale::where('status', 'voided')
                ->whereBetween('created_at', [
                    Carbon::parse($dateFrom)->startOfDay(),
                    Carbon::parse($dateTo)->endOfDay()
                ])->count(),
            'refunded' => Sale::where('status', 'refunded')
                ->whereBetween('created_at', [
                    Carbon::parse($dateFrom)->startOfDay(),
                    Carbon::parse($dateTo)->endOfDay()
                ])->count(),
            'partially_refunded' => Sale::where('status', 'partially_refunded')
                ->whereBetween('created_at', [
                    Carbon::parse($dateFrom)->startOfDay(),
                    Carbon::parse($dateTo)->endOfDay()
                ])->count(),
            'total_amount' => $query->sum('grand_total'),
        ];

        return view('reports::refunds', compact('sales', 'summary', 'dateFrom', 'dateTo'));
    }

    /**
     * Vendor-wise Purchase Report
     */
    public function vendorWise(Request $request)
    {
        $query = Vendor::withCount('purchases')
            ->with(['purchases' => function ($q) use ($request) {
                if ($request->has('date_from') && $request->date_from) {
                    $q->whereDate('purchase_date', '>=', $request->date_from);
                }
                if ($request->has('date_to') && $request->date_to) {
                    $q->whereDate('purchase_date', '<=', $request->date_to);
                }
            }]);

        // Date range filter
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));

        $vendors = $query->get()->map(function ($vendor) use ($dateFrom, $dateTo) {
            $purchases = Purchase::where('vendor_id', $vendor->id)
                ->whereBetween('purchase_date', [
                    Carbon::parse($dateFrom)->startOfDay(),
                    Carbon::parse($dateTo)->endOfDay()
                ])->get();

            $vendor->total_amount = $purchases->sum('grand_total');
            $vendor->purchase_count = $purchases->count();
            $vendor->purchases = $purchases;

            return $vendor;
        })->filter(function ($vendor) {
            return $vendor->purchase_count > 0;
        })->sortByDesc('total_amount');

        return view('reports::vendor-wise', compact('vendors', 'dateFrom', 'dateTo'));
    }

    /**
     * Product-wise Sales Report
     */
    public function productWise(Request $request)
    {
        $query = Product::with('category');

        // Category filter
        if ($request->has('category_id') && $request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        // Date range filter
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));

        $products = $query->get()->map(function ($product) use ($dateFrom, $dateTo) {
            $saleItems = SaleItem::where('product_id', $product->id)
                ->whereHas('sale', function ($q) use ($dateFrom, $dateTo) {
                    $q->where('status', 'completed')
                        ->whereBetween('created_at', [
                            Carbon::parse($dateFrom)->startOfDay(),
                            Carbon::parse($dateTo)->endOfDay()
                        ]);
                })->get();

            $product->total_quantity = $saleItems->sum('quantity');
            $product->total_amount = $saleItems->sum('total');
            $product->sale_count = $saleItems->groupBy('sale_id')->count();

            return $product;
        })->filter(function ($product) {
            return $product->total_quantity > 0;
        })->sortByDesc('total_amount');

        $categories = \App\Modules\ProductManagement\Models\Category::active()->get();

        return view('reports::product-wise', compact('products', 'categories', 'dateFrom', 'dateTo'));
    }
}


















