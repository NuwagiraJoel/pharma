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

namespace App\Http\Controllers;

use App\Modules\Pos\Models\Product;
use App\Modules\Pos\Models\ProductBatch;
use App\Modules\Pos\Models\Sale;
use App\Modules\Pos\Models\Payment;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Purchase\Models\Purchase;
use App\Support\MultiStoreHelper;
use App\Models\User;
use App\Models\Setting;
use App\Models\CashStore;
use App\Helpers\CurrencyHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // All stores use the same rich dashboard UI
        // Store context is set, so dashboard will show store-specific data via StoreScope
        
        $user = Auth::user();
        
        // If store_id is passed as query parameter (from "Enter Dashboard" in new tab), set session
        if ($request->has('store_id') && $request->store_id) {
            $storeId = $request->store_id;
            // Verify store exists and user has access
            if (MultiStoreHelper::available()) {
                $store = \Modules\MultiStore\Models\Store::find($storeId);
                if ($store && $user->canAccessStore($storeId)) {
                    session(['current_store_id' => $storeId]);
                    session(['store_context' => 'store']);
                    // Save session immediately to ensure it persists
                    session()->save();
                }
            }
        }
        
        // Verify store context is set correctly for debugging
        $currentStoreId = session('current_store_id');
        $storeContext = session('store_context');
        
        // If in store context, ensure we're filtering correctly
        if ($currentStoreId && $storeContext === 'store') {
            // Double-check: In store context, we should ONLY see data for this store
            // StoreScope will automatically filter all queries
        }
        
        // Redirect Superadmins to their dedicated dashboard (only if not in store context)
        // Only check email, not role - admin@pms.com has Super Admin role but should use default store
        // IMPORTANT: Only redirect if stores table exists to prevent redirect loops
        if ($user && $user->email === 'superadmin@ayaantec.com' && !session('current_store_id')) {
            // Check if stores table exists before redirecting (prevents redirect loop)
            if (\Illuminate\Support\Facades\Schema::hasTable('stores')) {
                // Only redirect if not in store context
                return redirect()->route('superadmin.dashboard');
            }
            // If stores table doesn't exist, continue to regular dashboard
        }
        
        // Check user permissions to determine what data to show
        $canViewProducts = $user->can('products.view');
        $canViewSales = $user->can('pos.view') || $user->can('view-sale');
        $canViewPurchases = $user->can('purchase.view');
        $canViewReports = $user->can('reports.view');
        $canViewPrescriptions = $user->can('prescriptions.view');
        $canViewInventory = $user->can('inventory.view') || $user->can('view-inventory');
        $canViewFinancial = $user->can('reports.view') || $user->can('settings.view');
        
        // Initialize variables with defaults
        $availableStock = 0;
        $lowStockCount = 0;
        $outOfStockCount = 0;
        $profitLossToday = ['net_profit' => 0, 'total_revenue' => 0, 'total_cost' => 0];
        $profitLossYesterday = ['net_profit' => 0, 'total_revenue' => 0, 'total_cost' => 0];
        $profitLossWeek = ['net_profit' => 0, 'total_revenue' => 0, 'total_cost' => 0];
        $profitLossMonth = ['net_profit' => 0, 'total_revenue' => 0, 'total_cost' => 0];
        $recentSales = collect();
        $recentPurchases = collect();
        $recentReturns = collect();
        $stockAlerts = collect();
        $expiredBatches = collect();
        $expiredCount = 0;
        $expiringSoon = collect();
        $expiringCount = 0;
        $expiringByMonth = collect();
        $totalInvoices = 0;
        $totalPaid = 0;
        $totalDiscount = 0;
        $totalDues = 0;
        $totalRefunds = 0;
        $returnHistory = collect();
        $salesTrend = collect();
        $cashStore = null;
        
        // Only load data if user has permission
        if ($canViewInventory || $canViewProducts) {
            // Medicine Info - Stock Status
            $availableStock = Product::where('is_active', true)->sum('stock');
            $lowStockCount = Product::where('is_active', true)
                ->whereRaw('stock <= low_stock_threshold')
                ->where('stock', '>', 0)
                ->count();
            $outOfStockCount = Product::where('is_active', true)
                ->where('stock', '<=', 0)
                ->count();
            
            // Stock Alerts - Low/Zero Stock Products
            $stockAlerts = Product::where('is_active', true)
                ->where(function ($query) {
                    $query->where('stock', '<=', 0)
                        ->orWhereRaw('stock <= low_stock_threshold');
                })
                ->with('category')
                ->orderByRaw('CASE WHEN stock = 0 THEN 0 ELSE 1 END')
                ->orderBy('stock', 'asc')
                ->limit(10)
                ->get();
            
            // Expired Products
            $expiredBatches = ProductBatch::where('expiry_date', '<', Carbon::now())
                ->where('stock', '>', 0)
                ->with('product')
                ->orderBy('expiry_date', 'asc')
                ->limit(10)
                ->get();
            $expiredCount = ProductBatch::where('expiry_date', '<', Carbon::now())
                ->where('stock', '>', 0)
                ->count();
            
            // Expiring Soon (within 90 days)
            $expiringSoon = ProductBatch::where('expiry_date', '>=', Carbon::now())
                ->where('expiry_date', '<=', Carbon::now()->addDays(90))
                ->where('stock', '>', 0)
                ->with('product')
                ->orderBy('expiry_date', 'asc')
                ->get();
            $expiringCount = $expiringSoon->count();
            
            // Group by month
            $expiringByMonth = $expiringSoon->groupBy(function ($batch) {
                return Carbon::parse($batch->expiry_date)->format('F');
            })->map->count();
        }
        
        if ($canViewFinancial || $canViewReports) {
            // Profit and Loss - Calculate for today, yesterday, week, month
            // Use try-catch to prevent crashes if calculation fails
            try {
                $profitLossController = new \App\Http\Controllers\ProfitLossController();
                $profitLossToday = $profitLossController->calculate(Carbon::today(), Carbon::today());
                $profitLossYesterday = $profitLossController->calculate(Carbon::yesterday(), Carbon::yesterday());
                $profitLossWeek = $profitLossController->calculate(Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek());
                $profitLossMonth = $profitLossController->calculate(Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth());
            } catch (\Exception $e) {
                // Log error but don't crash the dashboard
                \Log::warning('Profit/Loss calculation failed: ' . $e->getMessage());
                // Set default values
                $profitLossToday = ['net_profit' => 0, 'total_revenue' => 0, 'total_cost' => 0];
                $profitLossYesterday = ['net_profit' => 0, 'total_revenue' => 0, 'total_cost' => 0];
                $profitLossWeek = ['net_profit' => 0, 'total_revenue' => 0, 'total_cost' => 0];
                $profitLossMonth = ['net_profit' => 0, 'total_revenue' => 0, 'total_cost' => 0];
            }
        }
        
        if ($canViewSales) {
            // Recent Orders - Sales, Purchases, and Returns
            $recentSales = Sale::with(['items.product'])
                ->whereNull('voided_at')
                ->whereNull('refunded_at')
                ->latest()
                ->limit(5)
                ->get();
            
            // Recent Returns/Refunds
            $recentReturns = Sale::where(function ($query) {
                    $query->whereNotNull('refunded_at')
                        ->orWhere('status', 'refunded');
                })
                ->with(['items.product'])
                ->latest('refunded_at')
                ->limit(5)
                ->get();
            
            // Financial Summary
            $totalInvoices = Sale::whereNull('voided_at')->count();
            $totalPaid = Payment::where('status', 'paid')->sum('amount');
            $totalDiscount = Sale::whereNull('voided_at')->sum('discount_amount');
            
            // Calculate dues (unpaid sales) - Sales where payment status is not fully paid
            $totalSales = Sale::whereNull('voided_at')->sum('grand_total');
            $totalDues = max(0, $totalSales - $totalPaid);
            
            // Refunds
            $totalRefunds = Sale::whereNotNull('refunded_at')
                ->sum('grand_total');
            
            // Return/Refund History
            $returnHistory = Sale::whereNotNull('refunded_at')
                ->orWhere('status', 'refunded')
                ->with(['items.product', 'customer'])
                ->latest('refunded_at')
                ->limit(10)
                ->get();
            
            // Sales trend (last 7 days for graph)
            $salesTrend = Sale::whereNull('voided_at')
                ->where('created_at', '>=', Carbon::now()->subDays(7))
                ->selectRaw('DATE(created_at) as date, SUM(grand_total) as total')
                ->groupBy('date')
                ->orderBy('date', 'asc')
                ->get();
        }
        
        if ($canViewPurchases) {
            // Recent Purchases
            $recentPurchases = Purchase::latest('purchase_date')
                ->limit(5)
                ->get();
        }
        
        // Prescriptions Stats (only if user can view prescriptions)
        $totalPrescriptions = 0;
        $patientPrescriptions = 0;
        $customerPrescriptions = 0;
        if ($canViewPrescriptions) {
            $totalPrescriptions = Prescription::count();
            $patientPrescriptions = Prescription::whereNotNull('patient_name')->count();
            $customerPrescriptions = Prescription::whereNotNull('patient_phone')->count();
        }
        
        // Get currency symbol for display
        $currency = Setting::get('currency', 'USD');
        $currencySymbol = CurrencyHelper::getSymbol($currency);
        
        // Get Cash Store balances (only if user can view financial data)
        if ($canViewFinancial) {
            $cashStore = CashStore::getInstance();
        } else {
            // Create empty cash store object for Doctor role
            $cashStore = (object) [
                'store_cash' => 0,
                'bank_balance' => 0,
                'mfs_balance' => 0,
                'total_balance' => 0,
            ];
        }
        
        // Get timezone from settings for real-time clock
        $timezone = \App\Services\CentralizedSettingsService::getTimezone();

        return view('dashboard', compact(
            'availableStock',
            'lowStockCount',
            'outOfStockCount',
            'profitLossToday',
            'profitLossYesterday',
            'profitLossWeek',
            'profitLossMonth',
            'recentSales',
            'recentPurchases',
            'recentReturns',
            'stockAlerts',
            'totalPrescriptions',
            'patientPrescriptions',
            'customerPrescriptions',
            'expiredBatches',
            'expiredCount',
            'expiringSoon',
            'expiringCount',
            'expiringByMonth',
            'totalInvoices',
            'totalPaid',
            'totalDiscount',
            'totalDues',
            'totalRefunds',
            'returnHistory',
            'salesTrend',
            'currencySymbol',
            'cashStore',
            'timezone',
            'canViewProducts',
            'canViewSales',
            'canViewPurchases',
            'canViewReports',
            'canViewPrescriptions',
            'canViewInventory',
            'canViewFinancial'
        ));
    }
}
