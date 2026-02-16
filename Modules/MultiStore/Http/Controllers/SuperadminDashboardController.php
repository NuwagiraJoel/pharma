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

namespace Modules\MultiStore\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\Response;
use Modules\MultiStore\Models\Store;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Modules\MultiStore\Exports\ProfitLossExport;

class SuperadminDashboardController extends Controller
{
    /**
     * Display the superadmin dashboard.
     */
    public function index(): View|RedirectResponse
    {
        // Check if stores table exists - if not, redirect to main dashboard
        if (!\Illuminate\Support\Facades\Schema::hasTable('stores')) {
            return redirect()->route('dashboard')
                ->with('info', 'Multi-Store module is not installed. Super Admin dashboard requires the stores table.');
        }
        
        // Get currency symbol
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        
        // Check if this is a fresh Multi-Store installation (no stores created yet)
        // On fresh install, only show Main PMS data (store_id IS NULL)
        // Exclude soft-deleted stores from the count
        try {
            $isFreshInstall = Store::whereNull('deleted_at')->count() === 0;
            
            // Basic stats - only count non-deleted stores
            // On fresh install: Main PMS store counts as 1 active store (default store)
            $totalStores = Store::whereNull('deleted_at')->count();
            $activeStores = Store::whereNull('deleted_at')->where('is_active', true)->count();
        } catch (\Exception $e) {
            // If stores table doesn't exist or error, redirect to main dashboard
            \Log::error('Error accessing super admin dashboard: ' . $e->getMessage());
            return redirect()->route('dashboard')
                ->with('error', 'Multi-Store module is not properly installed. Please run migrations.');
        }
        
        // On fresh install, Main PMS store is counted as 1 active store
        if ($isFreshInstall) {
            $activeStores = 1; // Main PMS store (default store)
            $totalStores = 1; // Main PMS store (default store)
        }
        
        $stats = [
            'total_stores' => $totalStores,
            'active_stores' => $activeStores,
            'total_transfers' => \Modules\MultiStore\Models\StockTransfer::count(),
            'pending_transfers' => \Modules\MultiStore\Models\StockTransfer::where('status', 'pending')->count(),
        ];

        // Calculate network-wide sales (last 30 days)
        // On fresh install: only Main PMS (store_id IS NULL)
        // After stores created: all sales from active stores only (exclude deleted stores)
        $thirtyDaysAgo = now()->subDays(30);
        $networkSales = 0;
        $networkTransactions = 0;
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $salesQuery = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->where('created_at', '>=', $thirtyDaysAgo);
            
            // On fresh install, only show Main PMS sales (store_id IS NULL)
            if ($isFreshInstall) {
                $salesQuery->whereNull('store_id');
            } else {
                // After stores created: Only include sales from active stores (exclude deleted stores)
                // Get list of active store IDs
                try {
                    $activeStoreIds = Store::whereNull('deleted_at')->pluck('id')->toArray();
                    // Include Main PMS (store_id IS NULL) and all active stores
                    $salesQuery->where(function($query) use ($activeStoreIds) {
                        $query->whereNull('store_id') // Main PMS store
                              ->orWhereIn('store_id', $activeStoreIds); // Active stores only
                    });
                } catch (\Exception $e) {
                    // If error, only show Main PMS sales
                    $salesQuery->whereNull('store_id');
                }
            }
            
            $networkSales = $salesQuery->sum('grand_total');
            $networkTransactions = $salesQuery->count();
        }
        
        // Add Ecommerce sales to network sales (last 30 days)
        // Ecommerce orders belong to Main PMS store only (store_id = null)
        if (class_exists(\App\Modules\Ecommerce\Models\Order::class)) {
            $ecommerceSales = \App\Modules\Ecommerce\Models\Order::where('payment_status', 'paid')
                ->where('created_at', '>=', $thirtyDaysAgo)
                ->sum('total');
            
            $networkSales += $ecommerceSales;
            $networkTransactions += \App\Modules\Ecommerce\Models\Order::where('payment_status', 'paid')
                ->where('created_at', '>=', $thirtyDaysAgo)
                ->count();
        }
        
        // Calculate network balance
        // On fresh install: only Main PMS cash store (store_id IS NULL)
        // After stores created: only active stores (exclude deleted stores)
        $networkBalance = 0;
        $networkCash = 0;
        if (class_exists(\App\Models\CashStore::class)) {
            $cashStoresQuery = \App\Models\CashStore::withoutGlobalScopes();
            
            // On fresh install, only show Main PMS cash store
            if ($isFreshInstall) {
                $cashStoresQuery->whereNull('store_id');
            } else {
                // After stores created: Only include cash stores from active stores
                $activeStoreIds = Store::whereNull('deleted_at')->pluck('id')->toArray();
                $cashStoresQuery->where(function($query) use ($activeStoreIds) {
                    $query->whereNull('store_id') // Main PMS store
                          ->orWhereIn('store_id', $activeStoreIds); // Active stores only
                });
            }
            
            $cashStores = $cashStoresQuery->get();
            // total_balance is an accessor, so we need to calculate it manually
            foreach ($cashStores as $cashStore) {
                $networkBalance += $cashStore->total_balance; // Use accessor
                $networkCash += $cashStore->store_cash ?? 0;
            }
        }
        
        // Get low stock count (global) - bypass StoreScope
        // Low stock threshold is on Product table, not ProductBatch
        // On fresh install: only Main PMS products (store_id IS NULL)
        // After stores created: only active stores (exclude deleted stores)
        $lowStockCount = 0;
        if (class_exists(\App\Modules\Pos\Models\Product::class)) {
            $lowStockQuery = \App\Modules\Pos\Models\Product::withoutGlobalScopes()
                ->where('is_active', true)
                ->whereRaw('stock <= low_stock_threshold')
                ->where('stock', '>', 0);
            
            // On fresh install, only show Main PMS products
            if ($isFreshInstall) {
                $lowStockQuery->whereNull('store_id');
            } else {
                // After stores created: Only include products from active stores
                $activeStoreIds = Store::whereNull('deleted_at')->pluck('id')->toArray();
                $lowStockQuery->where(function($query) use ($activeStoreIds) {
                    $query->whereNull('store_id') // Main PMS store
                          ->orWhereIn('store_id', $activeStoreIds); // Active stores only
                });
            }
            
            $lowStockCount = $lowStockQuery->count();
        }
        
        // Get sales by branch (last 30 days - matching Total Network Sales period)
        // Always include Main PMS store (store_id IS NULL) and all created stores
        $branchSales = [];
        
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            // Always include Main PMS store (store_id IS NULL) in branch sales
            $mainPmsSales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->whereNull('store_id') // Main PMS store
                ->where('created_at', '>=', $thirtyDaysAgo)
                ->sum('grand_total');
            
            // Add Ecommerce sales to Main PMS store sales
            if (class_exists(\App\Modules\Ecommerce\Models\Order::class)) {
                $ecommerceSales = \App\Modules\Ecommerce\Models\Order::where('payment_status', 'paid')
                    ->where('created_at', '>=', $thirtyDaysAgo)
                    ->sum('total');
                $mainPmsSales += $ecommerceSales;
            }
            
            // Get default store name or use "Main PMS Store"
            try {
                $defaultStore = Store::where('is_default', true)->whereNull('deleted_at')->first();
                $mainStoreName = $defaultStore ? $defaultStore->name : 'Main PMS Store';
                $mainStoreCode = $defaultStore ? $defaultStore->code : 'MAIN';
            } catch (\Exception $e) {
                $mainStoreName = 'Main PMS Store';
                $mainStoreCode = 'MAIN';
            }
            
            $branchSales[] = [
                'store' => (object)['name' => $mainStoreName, 'code' => $mainStoreCode, 'id' => null],
                'sales' => (float)($mainPmsSales ?? 0)
            ];
            
            // After stores created: Show all other active stores (excluding soft-deleted and default)
            try {
                $stores = Store::whereNull('deleted_at')
                    ->where('is_default', false) // Exclude default store as it's already included above
                    ->get();
                
                foreach ($stores as $store) {
                    $sales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                        ->whereNull('voided_at')
                        ->where('created_at', '>=', $thirtyDaysAgo)
                        ->where('store_id', $store->id)
                        ->sum('grand_total');
                    $branchSales[] = [
                        'store' => $store,
                        'sales' => (float)($sales ?? 0) // Ensure it's always a number
                    ];
                }
            } catch (\Exception $e) {
                // If error, skip additional stores
            }
        }
        
        // Calculate revenue vs cost (last 30 days - matching Total Network Sales period)
        // Revenue uses networkSales (already calculated for 30 days, excludes deleted stores)
        $revenue = $networkSales;
        $cost = 0;
        if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
            $costQuery = \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                ->where('created_at', '>=', $thirtyDaysAgo); // Use 30 days to match revenue
            
            // Only include purchases from active stores (exclude deleted stores)
            if (!$isFreshInstall) {
                try {
                    $activeStoreIds = Store::whereNull('deleted_at')->pluck('id')->toArray();
                    $costQuery->where(function($query) use ($activeStoreIds) {
                        $query->whereNull('store_id') // Main PMS store
                              ->orWhereIn('store_id', $activeStoreIds); // Active stores only
                    });
                } catch (\Exception $e) {
                    // If error, only show Main PMS purchases
                    $costQuery->whereNull('store_id');
                }
            } else {
                // Fresh install: only Main PMS purchases
                $costQuery->whereNull('store_id');
            }
            
            $cost = $costQuery->sum('grand_total');
        }
        $netProfit = $revenue - $cost;
        
        // Get recent activity (high-value sales, new stores)
        // On fresh install: only Main PMS data
        // After stores created: only active stores (exclude deleted stores)
        $recentActivity = [];
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $highValueSalesQuery = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->where('grand_total', '>=', 1000);
            
            // On fresh install, only show Main PMS sales
            if ($isFreshInstall) {
                $highValueSalesQuery->whereNull('store_id');
            } else {
                // After stores created: Only include sales from active stores
                try {
                    $activeStoreIds = Store::whereNull('deleted_at')->pluck('id')->toArray();
                    $highValueSalesQuery->where(function($query) use ($activeStoreIds) {
                        $query->whereNull('store_id') // Main PMS store
                              ->orWhereIn('store_id', $activeStoreIds); // Active stores only
                    });
                } catch (\Exception $e) {
                    // If error, only show Main PMS sales
                    $highValueSalesQuery->whereNull('store_id');
                }
            }
            
            $highValueSales = $highValueSalesQuery->latest()->take(4)->get();
            foreach ($highValueSales as $sale) {
                $recentActivity[] = [
                    'type' => 'sale',
                    'message' => 'High-Value Sale: ' . $sale->invoice_no . ' - ' . number_format($sale->grand_total, 2),
                    'time' => $sale->created_at->diffForHumans(),
                    'timestamp' => $sale->created_at->timestamp, // For sorting
                    'icon' => 'dollar'
                ];
            }
        }
        
        // Add new stores to activity (only if stores exist)
        if (!$isFreshInstall) {
            try {
                $newStores = Store::latest()->take(2)->get();
                foreach ($newStores as $store) {
                    $recentActivity[] = [
                        'type' => 'store',
                        'message' => 'New Store Added: ' . $store->name,
                        'time' => $store->created_at->diffForHumans(),
                        'timestamp' => $store->created_at->timestamp, // For sorting
                        'icon' => 'building'
                    ];
                }
            } catch (\Exception $e) {
                // If error, skip new stores
            }
        }
        // Sort by timestamp (newest first) and take top 4
        usort($recentActivity, function($a, $b) {
            return ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0);
        });
        $recentActivity = array_slice($recentActivity, 0, 4);
        
        // Top performing stores
        $topStores = [];
        foreach ($branchSales as $branch) {
            $storeId = is_object($branch['store']) && isset($branch['store']->id) 
                ? $branch['store']->id 
                : null; // Main PMS store
            
            $transactionsQuery = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->where('created_at', '>=', $thirtyDaysAgo);
            
            if ($storeId) {
                $transactionsQuery->where('store_id', $storeId);
            } else {
                $transactionsQuery->whereNull('store_id'); // Main PMS
            }
            
            $transactions = $transactionsQuery->count();
            $topStores[] = [
                'store' => $branch['store'],
                'sales' => $branch['sales'],
                'transactions' => $transactions
            ];
        }
        usort($topStores, function($a, $b) {
            return $b['sales'] <=> $a['sales'];
        });

        try {
            $recentStores = Store::whereNull('deleted_at')->latest()->take(5)->get();
        } catch (\Exception $e) {
            $recentStores = collect();
        }
        
        $recentTransfers = \Modules\MultiStore\Models\StockTransfer::with(['fromStore', 'toStore'])
            ->latest()
            ->take(5)
            ->get();

        return view('multistore::superadmin.dashboard', compact(
            'stats', 
            'recentStores', 
            'recentTransfers',
            'currencySymbol',
            'networkSales',
            'networkTransactions',
            'networkBalance',
            'networkCash',
            'lowStockCount',
            'branchSales',
            'revenue',
            'cost',
            'netProfit',
            'recentActivity',
            'topStores'
        ));
    }

    /**
     * Clear store context.
     */
    public function clearStoreContext(Request $request): RedirectResponse
    {
        session()->forget('current_store_id');
        session()->forget('store_context');
        
        return redirect()->route('superadmin.dashboard')
            ->with('success', 'Store context cleared.');
    }

    /**
     * Enter a store dashboard (set store context).
     */
    public function enterStore(Request $request, Store $store): RedirectResponse
    {
        $user = $request->user();

        // Verify user has access to this store
        if (!$user->canAccessStore($store->id)) {
            return redirect()->route('superadmin.stores.index')
                ->with('error', 'You do not have access to this store.');
        }

        // Set store context in session
        session(['current_store_id' => $store->id]);
        session(['store_context' => 'store']);
        session()->save();

        // Redirect to main dashboard with store context
        // Pass store_id as query parameter to ensure it's set even in new tab
        return redirect()->route('dashboard', ['store_id' => $store->id])
            ->with('success', "Entered {$store->name} dashboard. You are now viewing this store's data.");
    }

    /**
     * Display list of stores.
     */
    public function stores(): View
    {
        $stores = Store::with('users')->latest()->paginate(15);
        return view('multistore::superadmin.stores.index', compact('stores'));
    }

    /**
     * Display list of deleted stores.
     */
    public function deletedStores(): View
    {
        $stores = Store::onlyTrashed()->with('users')->latest('deleted_at')->paginate(15);
        return view('multistore::superadmin.stores.deleted', compact('stores'));
    }

    /**
     * Restore a soft-deleted store.
     */
    public function restoreStore(Request $request, $id): RedirectResponse
    {
        $store = Store::onlyTrashed()->findOrFail($id);
        
        $store->restore();
        
        return redirect()->route('superadmin.stores.deleted')
            ->with('success', "Store '{$store->name}' has been restored successfully.");
    }

    /**
     * Permanently delete a store (force delete).
     */
    public function forceDeleteStore(Request $request, $id): RedirectResponse
    {
        $store = Store::onlyTrashed()->findOrFail($id);
        
        // Prevent permanent deletion of default store
        if ($store->is_default) {
            return redirect()->back()->with('error', 'Cannot permanently delete the default store. The default store is required for the system.');
        }

        // Get related data count before deletion
        $relatedData = $this->getStoreRelatedDataCount($store->id);
        
        // Require explicit confirmation checkbox
        if (!$request->has('confirm_permanent_delete') || $request->input('confirm_permanent_delete') != '1') {
            return redirect()->back()->with('error', 
                "Please check the confirmation checkbox to permanently delete this store. " .
                ($relatedData['total'] > 0 ? 
                    "This store has related data (Sales: {$relatedData['sales']}, Products: {$relatedData['products']}, Purchases: {$relatedData['purchases']}). " .
                    "Permanent deletion will remove all this data." : 
                    "")
            );
        }
        
        $storeName = $store->name;
        
        // Permanently delete the store
        $store->forceDelete();
        
        return redirect()->route('superadmin.stores.deleted')
            ->with('success', "Store '{$storeName}' has been permanently deleted. All related data has been removed.");
    }

    /**
     * Show the form for creating a new store.
     */
    public function createStore(): View
    {
        return view('multistore::superadmin.stores.create');
    }

    /**
     * Store a newly created store.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:stores,code'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'manager_name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        // Ensure is_default is always false for new stores (Main PMS is the only default)
        $validated['is_default'] = false;

        Store::create($validated);

        return redirect()->route('superadmin.stores.index')
            ->with('success', 'Store created successfully.');
    }

    /**
     * Display store settings.
     */
    public function storeSettings(Store $store): View
    {
        $store->load('users');
        return view('multistore::superadmin.stores.settings', compact('store'));
    }

    /**
     * Update store settings.
     */
    public function updateStoreSettings(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:stores,code,' . $store->id],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'manager_name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'is_default' => ['boolean'],
        ]);

        if ($request->boolean('is_default')) {
            Store::where('id', '!=', $store->id)
                ->where('is_default', true)
                ->update(['is_default' => false]);
        }

        $store->update($validated);

        return redirect()->back()->with('success', 'Store settings updated successfully.');
    }

    /**
     * Toggle store status.
     */
    public function toggleStoreStatus(Store $store): RedirectResponse
    {
        $store->update(['is_active' => !$store->is_active]);
        $status = $store->is_active ? 'activated' : 'deactivated';
        
        return redirect()->back()->with('success', "Store {$status} successfully.");
    }

    /**
     * Delete a store.
     */
    public function deleteStore(Store $store): RedirectResponse
    {
        // Prevent deletion of default store
        if ($store->is_default) {
            return redirect()->back()->with('error', 'Cannot delete the default store. The default store is required for the system.');
        }

        // Check for related data before deletion
        $relatedData = $this->getStoreRelatedDataCount($store->id);
        
        // Use soft delete (Store model uses SoftDeletes)
        // This preserves all data but hides the store from listings
        $store->delete();
        
        $message = "Store '{$store->name}' has been deleted (soft delete). ";
        if ($relatedData['total'] > 0) {
            $message .= "Related data (Sales: {$relatedData['sales']}, Products: {$relatedData['products']}, Purchases: {$relatedData['purchases']}) is preserved but hidden.";
        }
        
        return redirect()->route('superadmin.stores.index')
            ->with('success', $message);
    }

    /**
     * Get count of related data for a store
     */
    private function getStoreRelatedDataCount(int $storeId): array
    {
        $counts = [
            'sales' => 0,
            'products' => 0,
            'purchases' => 0,
            'batches' => 0,
            'users' => 0,
            'transfers' => 0,
            'total' => 0,
        ];

        // Count sales
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $counts['sales'] = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->where('store_id', $storeId)
                ->whereNull('voided_at')
                ->count();
        }

        // Count products
        if (class_exists(\App\Modules\Pos\Models\Product::class)) {
            $counts['products'] = \App\Modules\Pos\Models\Product::withoutGlobalScopes()
                ->where('store_id', $storeId)
                ->count();
        }

        // Count purchases
        if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
            $counts['purchases'] = \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                ->where('store_id', $storeId)
                ->count();
        }

        // Count product batches
        if (class_exists(\App\Modules\Pos\Models\ProductBatch::class)) {
            $counts['batches'] = \App\Modules\Pos\Models\ProductBatch::withoutGlobalScopes()
                ->where('store_id', $storeId)
                ->count();
        }

        // Count users assigned to this store
        $counts['users'] = \App\Models\User::withoutGlobalScopes()
            ->where('store_id', $storeId)
            ->count();
        
        // Count users via pivot table
        $counts['users'] += \DB::table('store_user')
            ->where('store_id', $storeId)
            ->count();

        // Count stock transfers involving this store
        if (class_exists(\Modules\MultiStore\Models\StockTransfer::class)) {
            $counts['transfers'] = \Modules\MultiStore\Models\StockTransfer::withoutGlobalScopes()
                ->where(function($query) use ($storeId) {
                    $query->where('from_store_id', $storeId)
                          ->orWhere('to_store_id', $storeId);
                })
                ->count();
        }

        $counts['total'] = array_sum($counts);
        
        return $counts;
    }

    /**
     * Show assign managers form.
     */
    public function assignManagers(Store $store): View
    {
        $store->load('users');
        $allUsers = \App\Models\User::whereHas('roles', function($q) {
            $q->whereIn('name', ['Admin', 'Manager', 'Super Admin']);
        })->get();
        
        return view('multistore::superadmin.stores.assign-managers', compact('store', 'allUsers'));
    }

    /**
     * Store assigned managers.
     */
    public function assignManagersStore(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'user_ids' => ['required', 'array'],
            'user_ids.*' => ['exists:users,id'],
            'primary_user_id' => ['nullable', 'exists:users,id'],
        ]);

        // Sync users to store
        $store->users()->sync($validated['user_ids']);

        // Set primary user
        if (isset($validated['primary_user_id'])) {
            $store->users()->updateExistingPivot($validated['primary_user_id'], ['is_primary' => true]);
            $store->users()->wherePivot('user_id', '!=', $validated['primary_user_id'])
                ->update(['is_primary' => false]);
        }

        return redirect()->back()->with('success', 'Managers assigned successfully.');
    }

    /**
     * Display global stock view.
     */
    public function globalStock(): View
    {
        $search = request('search', '');
        $lowStockOnly = request('low_stock_only', false);
        
        // Get all products across all stores, grouped by product ID
        $productsQuery = \App\Modules\Pos\Models\Product::withoutGlobalScopes()
            ->with('category')
            ->select('id', 'name', 'sku', 'barcode', 'stock', 'low_stock_threshold', 'store_id', 'category_id', 'price', 'purchase_price')
            ->where('is_active', true);
        
        if ($search) {
            $productsQuery->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }
        
        $allProducts = $productsQuery->get();
        
        // Group by product ID and aggregate
        $aggregatedProducts = $allProducts->groupBy('id')->map(function ($group) {
            $firstProduct = $group->first();
            $totalStock = $group->sum('stock');
            $stores = $group->pluck('store_id')->filter()->unique();
            $storeDetails = $group->map(function ($p) {
                return [
                    'store_id' => $p->store_id,
                    'store_name' => $p->store_id ? (Store::find($p->store_id)->name ?? 'N/A') : 'Main PMS',
                    'stock' => $p->stock,
                ];
            })->values();
            
            return [
                'product' => $firstProduct,
                'total_stock' => $totalStock,
                'store_count' => $stores->count(),
                'stores' => $stores,
                'store_details' => $storeDetails,
                'is_low_stock' => $totalStock <= $firstProduct->low_stock_threshold,
            ];
        })->values();
        
        // Filter low stock if requested
        if ($lowStockOnly) {
            $aggregatedProducts = $aggregatedProducts->filter(function ($item) {
                return $item['is_low_stock'];
            })->values();
        }
        
        // Sort by total stock (ascending for low stock first)
        $aggregatedProducts = $aggregatedProducts->sortBy('total_stock')->values();
        
        return view('multistore::superadmin.inventory.global-stock', compact('aggregatedProducts', 'search', 'lowStockOnly'));
    }

    /**
     * Display master catalog.
     */
    public function masterCatalog(): View
    {
        // TODO: Implement master product catalog
        return view('multistore::superadmin.inventory.master-catalog');
    }

    /**
     * Display branch revenue.
     */
    public function branchRevenue(): View
    {
        $startDate = request('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = request('end_date', now()->endOfMonth()->format('Y-m-d'));
        
        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        
        return view('multistore::superadmin.finance.branch-revenue', compact('startDate', 'endDate', 'start', 'end'));
    }

    /**
     * Display expenses.
     */
    public function expenses(): View
    {
        $startDate = request('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = request('end_date', now()->endOfMonth()->format('Y-m-d'));
        
        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        
        return view('multistore::superadmin.finance.expenses', compact('startDate', 'endDate', 'start', 'end'));
    }

    /**
     * Display tax summary.
     */
    public function taxSummary(): View
    {
        $startDate = request('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = request('end_date', now()->endOfMonth()->format('Y-m-d'));
        
        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        $isFreshInstall = Store::whereNull('deleted_at')->count() === 0;
        
        $branchTax = [];
        
        if ($isFreshInstall) {
            // Fresh install: Only show Main PMS store data
            if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                $sales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->whereBetween('created_at', [$start, $end])
                    ->get();
                
                $branchTax[] = [
                    'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN', 'id' => null],
                    'total_tax' => $sales->sum('tax_amount') + $sales->sum('vat_amount'),
                    'total_sales' => $sales->sum('grand_total'),
                    'transactions' => $sales->count(),
                ];
            }
        } else {
            // After stores created: include Main PMS + all stores
            try {
                if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                    $mainSales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                        ->whereNull('voided_at')
                        ->whereNull('store_id')
                        ->whereBetween('created_at', [$start, $end])
                        ->get();
                    
                    $branchTax[] = [
                        'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN', 'id' => null],
                        'total_tax' => $mainSales->sum('tax_amount') + $mainSales->sum('vat_amount'),
                        'total_sales' => $mainSales->sum('grand_total'),
                        'transactions' => $mainSales->count(),
                    ];
                }

                $stores = Store::whereNull('deleted_at')->where('is_default', false)->get();
                
                foreach ($stores as $store) {
                    if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                        $sales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                            ->whereNull('voided_at')
                            ->where('store_id', $store->id)
                            ->whereBetween('created_at', [$start, $end])
                            ->get();
                        
                        $branchTax[] = [
                            'store' => $store,
                            'total_tax' => $sales->sum('tax_amount') + $sales->sum('vat_amount'),
                            'total_sales' => $sales->sum('grand_total'),
                            'transactions' => $sales->count(),
                        ];
                    }
                }
            } catch (\Exception $e) {
                // If error, skip stores
            }
        }
        
        $totalTax = collect($branchTax)->sum('total_tax');
        $totalSales = collect($branchTax)->sum('total_sales');
        $avgTaxRate = $totalSales > 0 ? ($totalTax / $totalSales * 100) : 0;
        
        return view('multistore::superadmin.finance.tax-summary', compact(
            'branchTax', 'totalTax', 'totalSales', 'avgTaxRate', 'currencySymbol', 'startDate', 'endDate'
        ));
    }

    /**
     * Display sales performance.
     */
    public function salesPerformance(): View
    {
        $startDate = request('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = request('end_date', now()->endOfMonth()->format('Y-m-d'));
        
        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        
        return view('multistore::superadmin.analytics.sales-performance', compact('startDate', 'endDate', 'start', 'end'));
    }

    /**
     * Display top branches.
     */
    public function topBranches(): View
    {
        $startDate = request('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = request('end_date', now()->endOfMonth()->format('Y-m-d'));
        
        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        
        return view('multistore::superadmin.analytics.top-branches', compact('startDate', 'endDate', 'start', 'end'));
    }

    /**
     * Display enterprise profit/loss.
     */
    public function enterpriseProfitLoss(): View
    {
        $startDate = request('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = request('end_date', now()->endOfMonth()->format('Y-m-d'));
        
        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        
        // Network-wide Revenue (all sales)
        $revenue = 0;
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $revenue = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->whereBetween('created_at', [$start, $end])
                ->sum('grand_total');
        }
        
        // Network-wide Cost (all purchases)
        $cost = 0;
        if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
            $cost = \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                ->whereBetween('created_at', [$start, $end])
                ->sum('grand_total');
        }
        
        // Network-wide Expenses (if expense module exists)
        $expenses = 0;
        if (class_exists(\App\Modules\Expense\Models\Expense::class)) {
            $expenses = \App\Modules\Expense\Models\Expense::withoutGlobalScopes()
                ->whereBetween('created_at', [$start, $end])
                ->sum('amount');
        }
        
        $grossProfit = $revenue - $cost;
        $netProfit = $grossProfit - $expenses;
        $profitMargin = $revenue > 0 ? ($netProfit / $revenue * 100) : 0;
        
        // Store-wise breakdown
        $storeBreakdown = Store::whereNull('deleted_at')->get()->map(function ($store) use ($start, $end) {
            $storeRevenue = 0;
            $storeCost = 0;
            $storeExpenses = 0;
            
            if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                $storeRevenue = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('grand_total');
            }
            
            if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
                $storeCost = \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('grand_total');
            }
            
            if (class_exists(\App\Modules\Expense\Models\Expense::class)) {
                $storeExpenses = \App\Modules\Expense\Models\Expense::withoutGlobalScopes()
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('amount');
            }
            
            $storeGrossProfit = $storeRevenue - $storeCost;
            $storeNetProfit = $storeGrossProfit - $storeExpenses;
            $storeProfitMargin = $storeRevenue > 0 ? ($storeNetProfit / $storeRevenue * 100) : 0;
            
            return [
                'store' => $store,
                'revenue' => $storeRevenue,
                'cost' => $storeCost,
                'expenses' => $storeExpenses,
                'gross_profit' => $storeGrossProfit,
                'net_profit' => $storeNetProfit,
                'profit_margin' => $storeProfitMargin,
            ];
        });
        
        // Main PMS Store (store_id IS NULL)
        $mainPmsRevenue = 0;
        $mainPmsCost = 0;
        $mainPmsExpenses = 0;
        
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $mainPmsRevenue = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->whereNull('store_id')
                ->whereBetween('created_at', [$start, $end])
                ->sum('grand_total');
        }
        
        if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
            $mainPmsCost = \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                ->whereNull('store_id')
                ->whereBetween('created_at', [$start, $end])
                ->sum('grand_total');
        }
        
        if (class_exists(\App\Modules\Expense\Models\Expense::class)) {
            $mainPmsExpenses = \App\Modules\Expense\Models\Expense::withoutGlobalScopes()
                ->whereNull('store_id')
                ->whereBetween('created_at', [$start, $end])
                ->sum('amount');
        }
        
        $mainPmsGrossProfit = $mainPmsRevenue - $mainPmsCost;
        $mainPmsNetProfit = $mainPmsGrossProfit - $mainPmsExpenses;
        $mainPmsProfitMargin = $mainPmsRevenue > 0 ? ($mainPmsNetProfit / $mainPmsRevenue * 100) : 0;
        
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        
        return view('multistore::superadmin.analytics.profit-loss', compact(
            'revenue', 'cost', 'expenses', 'grossProfit', 'netProfit', 'profitMargin',
            'storeBreakdown', 'mainPmsRevenue', 'mainPmsCost', 'mainPmsExpenses',
            'mainPmsGrossProfit', 'mainPmsNetProfit', 'mainPmsProfitMargin',
            'startDate', 'endDate', 'currencySymbol'
        ));
    }

    /**
     * Display sales by branch report.
     */
    public function salesByBranch(): View
    {
        $startDate = request('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = request('end_date', now()->endOfMonth()->format('Y-m-d'));
        
        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        
        return view('multistore::superadmin.reports.sales-by-branch', compact('startDate', 'endDate', 'start', 'end'));
    }

    /**
     * Display top performing report.
     */
    public function topPerforming(): View
    {
        $startDate = request('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = request('end_date', now()->endOfMonth()->format('Y-m-d'));
        
        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        
        return view('multistore::superadmin.reports.top-performing', compact('startDate', 'endDate', 'start', 'end'));
    }

    /**
     * Display bulk upload products form.
     */
    public function bulkUploadProducts(): View
    {
        try {
            $stores = Store::whereNull('deleted_at')->where('is_active', true)->get();
        } catch (\Exception $e) {
            $stores = collect();
        }
        return view('multistore::superadmin.products.bulk-upload', compact('stores'));
    }

    /**
     * Handle bulk upload products.
     */
    public function bulkUploadProductsStore(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|mimes:csv,txt,xlsx,xls|max:10240', // 10MB max
            'store_id' => 'required|exists:stores,id',
        ]);

        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $storeId = $request->store_id;

        // Set store context for product creation
        session(['current_store_id' => $storeId]);
        session(['store_context' => 'store']);

        DB::beginTransaction();
        try {
            $successCount = 0;
            $errorCount = 0;
            $errors = [];

            if (in_array($extension, ['csv', 'txt'])) {
                $data = array_map('str_getcsv', file($file->getRealPath()));
                $headers = array_shift($data); // Remove header row
            } else {
                return back()->with('error', 'Excel file support coming soon. Please use CSV format.');
            }

            // Get valid unit types from settings
            $unitTypesJson = \App\Models\Setting::where('key', 'unit_types')->value('value');
            $validUnitTypes = $unitTypesJson ? json_decode($unitTypesJson, true) : ['tablets', 'ml', 'g', 'mg', 'units', 'pieces', 'bottles', 'boxes'];

            // Pre-validate: Check for duplicate batch numbers within the CSV file
            // Only batch numbers need to be unique - barcodes and SKUs can be auto-generated if duplicates
            $csvBatchNumbers = [];
            $skipRows = []; // Track rows to skip due to duplicate batch numbers
            foreach ($data as $index => $row) {
                $batchNo = trim($row[9] ?? '');
                if (!empty($batchNo)) {
                    if (isset($csvBatchNumbers[$batchNo])) {
                        $errors[] = "Row " . ($index + 2) . ": Duplicate batch number '{$batchNo}' found in CSV file (also appears in row " . ($csvBatchNumbers[$batchNo] + 2) . "). Batch numbers must be unique.";
                        $errorCount++;
                        $skipRows[$index] = true; // Mark this row to skip
                        // Also mark the first occurrence as duplicate
                        $firstOccurrenceIndex = $csvBatchNumbers[$batchNo];
                        if (!isset($skipRows[$firstOccurrenceIndex])) {
                            $errors[] = "Row " . ($firstOccurrenceIndex + 2) . ": Duplicate batch number '{$batchNo}' found in CSV file (also appears in row " . ($index + 2) . "). Batch numbers must be unique.";
                            $errorCount++;
                            $skipRows[$firstOccurrenceIndex] = true;
                        }
                    } else {
                        $csvBatchNumbers[$batchNo] = $index;
                    }
                }
            }

            // Pre-validate: Check all batch numbers against database in one query
            $existingBatchNumbers = [];
            if (!empty($csvBatchNumbers)) {
                $batchNos = array_keys($csvBatchNumbers);
                $existingBatches = \App\Modules\Pos\Models\ProductBatch::withoutGlobalScopes()
                    ->whereIn('batch_no', $batchNos)
                    ->get();
                
                foreach ($existingBatches as $batch) {
                    $storeName = 'Unknown Store';
                    if ($batch->store_id) {
                        $existingStore = Store::find($batch->store_id);
                        if ($existingStore) {
                            $storeName = $existingStore->name;
                        }
                    } else {
                        $storeName = 'Main PMS Store';
                    }
                    $existingBatchNumbers[$batch->batch_no] = $storeName;
                    
                    // Mark the row with this batch number to skip
                    if (isset($csvBatchNumbers[$batch->batch_no])) {
                        $rowIndex = $csvBatchNumbers[$batch->batch_no];
                        if (!isset($skipRows[$rowIndex])) {
                            $errors[] = "Row " . ($rowIndex + 2) . ": Batch Number '{$batch->batch_no}' already exists in {$storeName}. Batch numbers must be unique across all stores.";
                            $errorCount++;
                            $skipRows[$rowIndex] = true;
                        }
                    }
                }
            }

            foreach ($data as $index => $row) {
                // Skip rows that have duplicate batch numbers (only batch numbers must be unique)
                if (isset($skipRows[$index])) {
                    continue;
                }
                
                try {
                    // Map CSV columns: Name*, Category, SKU, Barcode, Strength, Unit Type*, Price*, Purchase Price*, Stock*, Batch No*, Expiry Date*, Vendor, Description
                    $sku = trim($row[2] ?? '');
                    $barcode = trim($row[3] ?? '');
                    
                    // Get store code for generating unique SKU/barcode if needed
                    $store = Store::find($storeId);
                    $storeCode = $store ? $store->code : 'STORE';
                    
                    // Handle SKU duplicates - generate unique SKU if it already exists
                    if (!empty($sku)) {
                        $skuExists = \App\Modules\Pos\Models\Product::withoutGlobalScopes()
                            ->where('sku', $sku)
                            ->exists();
                        
                        if ($skuExists) {
                            // Generate unique SKU
                            $sku = 'SKU-' . $storeCode . '-' . now()->format('Ymd') . '-' . strtoupper(uniqid());
                        }
                    }
                    
                    // Handle barcode duplicates - generate unique barcode if it already exists
                    if (!empty($barcode)) {
                        $barcodeExists = \App\Modules\Pos\Models\Product::withoutGlobalScopes()
                            ->where('barcode', $barcode)
                            ->exists();
                        
                        if ($barcodeExists) {
                            // Generate unique barcode
                            $barcode = 'BC-' . $storeCode . '-' . now()->format('Ymd') . '-' . strtoupper(uniqid());
                        }
                    }
                    
                    $productData = [
                        'name' => $row[0] ?? null,
                        'category_id' => $this->findOrCreateCategory($row[1] ?? null),
                        'sku' => $sku,
                        'barcode' => $barcode,
                        'strength' => $row[4] ?? null,
                        'unit_type' => $row[5] ?? 'units',
                        'price' => $row[6] ?? 0,
                        'purchase_price' => $row[7] ?? 0,
                        'stock' => $row[8] ?? 0,
                        'batch_no' => $row[9] ?? null,
                        'expiry_date' => $row[10] ?? null,
                        'vendor_id' => $this->findVendor($row[11] ?? null),
                        'description' => $row[12] ?? null,
                        'low_stock_threshold' => 10,
                        'is_active' => true,
                        'store_id' => $storeId,
                    ];

                    // Validate all required fields
                    $requiredFields = [
                        'name' => 'Product Name',
                        'unit_type' => 'Unit Type',
                        'price' => 'Selling Price',
                        'purchase_price' => 'Purchase Price',
                        'stock' => 'Stock',
                        'batch_no' => 'Batch Number',
                        'expiry_date' => 'Expiry Date',
                    ];

                    $missingFields = [];
                    foreach ($requiredFields as $field => $label) {
                        if (empty($productData[$field])) {
                            $missingFields[] = $label;
                        }
                    }

                    if (!empty($missingFields)) {
                        throw new \Exception('Required fields missing: ' . implode(', ', $missingFields));
                    }

                    // Validate numeric fields
                    if (!is_numeric($productData['price']) || $productData['price'] < 0) {
                        throw new \Exception('Selling Price must be a valid number greater than or equal to 0');
                    }

                    if (!is_numeric($productData['purchase_price']) || $productData['purchase_price'] < 0) {
                        throw new \Exception('Purchase Price must be a valid number greater than or equal to 0');
                    }

                    if (!is_numeric($productData['stock']) || $productData['stock'] < 0) {
                        throw new \Exception('Stock must be a valid number greater than or equal to 0');
                    }

                    // Validate expiry date format
                    if (!empty($productData['expiry_date'])) {
                        try {
                            $expiryDate = \Carbon\Carbon::parse($productData['expiry_date']);
                            if ($expiryDate->isPast()) {
                                throw new \Exception('Expiry Date must be a future date');
                            }
                        } catch (\Exception $e) {
                            throw new \Exception('Invalid Expiry Date format. Use YYYY-MM-DD format (e.g., 2026-12-31)');
                        }
                    }

                    // Normalize and validate unit_type
                    $normalizedUnitType = strtolower(trim($productData['unit_type']));
                    
                    $unitTypeMap = [
                        'tablet' => 'tablets',
                        'milliliter' => 'ml',
                        'millilitre' => 'ml',
                        'gram' => 'g',
                        'milligram' => 'mg',
                        'milligramme' => 'mg',
                        'unit' => 'units',
                        'piece' => 'pieces',
                        'bottle' => 'bottles',
                        'box' => 'boxes',
                        'capsule' => 'capsules',
                        'capsules' => 'capsules',
                        'puff' => 'puff',
                        'puffs' => 'puff',
                        'tube' => 'tube',
                        'tubes' => 'tube',
                        'vial' => 'vial',
                        'vials' => 'vial',
                        'pen' => 'pen',
                        'pens' => 'pen',
                        'syringe' => 'syringes',
                        'syringes' => 'syringes',
                        'sachet' => 'sachets',
                        'sachets' => 'sachets',
                        'pack' => 'packs',
                        'packs' => 'packs',
                        'strip' => 'strips',
                        'strips' => 'strips',
                    ];
                    
                    if (isset($unitTypeMap[$normalizedUnitType])) {
                        $normalizedUnitType = $unitTypeMap[$normalizedUnitType];
                    }
                    
                    $extendedValidTypes = array_merge($validUnitTypes, [
                        'capsules', 'puff', 'tube', 'vial', 'pen', 'syringes', 
                        'sachets', 'packs', 'strips'
                    ]);
                    $extendedValidTypesLower = array_map('strtolower', $extendedValidTypes);
                    
                    if (!in_array($normalizedUnitType, $extendedValidTypesLower)) {
                        throw new \Exception('Invalid Unit Type "' . $productData['unit_type'] . '". Valid types: ' . implode(', ', $extendedValidTypes));
                    }
                    $productData['unit_type'] = $normalizedUnitType;

                    // Auto-generate SKU if empty
                    if (empty($productData['sku'])) {
                        $productData['sku'] = 'SKU-' . \Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(8));
                    }

                    // Auto-generate barcode if empty
                    if (empty($productData['barcode'])) {
                        $productData['barcode'] = 'BC-' . now()->format('Ymd') . '-' . \Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(6));
                    }

                    // Calculate markup percent only when both prices are provided
                    if ($productData['purchase_price'] > 0 && $productData['price'] > 0) {
                        $markupPercent = (($productData['price'] / $productData['purchase_price']) - 1) * 100;
                        $productData['markup_percent'] = round($markupPercent, 2);
                    } else {
                        unset($productData['markup_percent']);
                    }

                    // MANDATORY: Validate batch number BEFORE creating product
                    if (empty($productData['batch_no']) || empty($productData['expiry_date'])) {
                        throw new \Exception('Batch Number and Expiry Date are mandatory for all products');
                    }

                    // Check if batch number already exists in database (pre-validated, but double-check for safety)
                    if (isset($existingBatchNumbers[$productData['batch_no']])) {
                        throw new \Exception('Batch Number "' . $productData['batch_no'] . '" already exists in ' . $existingBatchNumbers[$productData['batch_no']] . '. Batch numbers must be unique across all stores.');
                    }

                    // Create product
                    $product = \App\Modules\Pos\Models\Product::withoutGlobalScopes()->create([
                        'name' => $productData['name'],
                        'category_id' => $productData['category_id'],
                        'vendor_id' => $productData['vendor_id'],
                        'store_id' => $storeId,
                        'sku' => $productData['sku'],
                        'barcode' => $productData['barcode'],
                        'strength' => $productData['strength'],
                        'unit_type' => $productData['unit_type'],
                        'price' => $productData['price'],
                        'purchase_price' => $productData['purchase_price'],
                        'markup_percent' => $productData['markup_percent'] ?? null,
                        'stock' => $productData['stock'],
                        'low_stock_threshold' => $productData['low_stock_threshold'],
                        'description' => $productData['description'],
                        'is_active' => $productData['is_active'],
                    ]);

                    // Create batch - MANDATORY for all products
                    \App\Modules\Pos\Models\ProductBatch::withoutGlobalScopes()->create([
                        'product_id' => $product->id,
                        'store_id' => $storeId,
                        'batch_no' => $productData['batch_no'],
                        'expiry_date' => $productData['expiry_date'],
                        'stock' => $productData['stock'],
                    ]);

                    $successCount++;
                } catch (\Exception $e) {
                    $errorCount++;
                    $errors[] = "Row " . ($index + 2) . ": " . $e->getMessage();
                }
            }

            DB::commit();

            // Clear store context after upload
            session()->forget('current_store_id');
            session()->forget('store_context');

            $message = "Bulk upload completed. Success: {$successCount}, Errors: {$errorCount}";
            if ($errorCount > 0) {
                $message .= "\nErrors:\n" . implode("\n", array_slice($errors, 0, 10));
                if (count($errors) > 10) {
                    $message .= "\n... and " . (count($errors) - 10) . " more errors";
                }
            }

            return redirect()
                ->route('superadmin.products.bulk-upload')
                ->with($errorCount > 0 ? 'warning' : 'success', $message);
        } catch (\Throwable $e) {
            DB::rollBack();
            // Clear store context on error
            session()->forget('current_store_id');
            session()->forget('store_context');
            return back()
                ->with('error', 'Bulk upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Download bulk upload template.
     */
    public function bulkUploadProductsTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="products_template.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');

            // BOM for Excel UTF-8 support
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header row with mandatory fields marked with asterisk
            fputcsv($file, [
                'Name*',
                'Category',
                'SKU',
                'Barcode',
                'Strength',
                'Unit Type*',
                'Price*',
                'Purchase Price*',
                'Stock*',
                'Batch No*',
                'Expiry Date*',
                'Vendor',
                'Description'
            ]);

            // Example rows
            fputcsv($file, [
                'Paracetamol 500mg',
                'Medicine',
                'SKU-001',
                'BC-001',
                '500mg',
                'tablets',
                '10.00',
                '7.50',
                '100',
                'BATCH-001',
                '2026-12-31',
                'ABC Pharma',
                'Common pain reliever'
            ]);

            fputcsv($file, [
                'Aspirin 100mg',
                'Medicine',
                'SKU-002',
                'BC-002',
                '100mg',
                'tablets',
                '8.00',
                '6.00',
                '50',
                'BATCH-002',
                '2026-06-30',
                'XYZ Medical',
                'Blood thinner'
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Find or create category by name.
     */
    private function findOrCreateCategory($categoryName)
    {
        if (empty($categoryName)) {
            return null;
        }

        $category = \App\Modules\ProductManagement\Models\Category::where('name', 'like', "%{$categoryName}%")->first();

        if (!$category) {
            // Create category if it doesn't exist
            $category = \App\Modules\ProductManagement\Models\Category::create([
                'name' => $categoryName,
                'is_active' => true,
            ]);
        }

        return $category->id;
    }

    /**
     * Find vendor by name.
     */
    private function findVendor($vendorName)
    {
        if (empty($vendorName)) {
            return null;
        }

        // Use withoutGlobalScopes to search across all stores
        $vendor = \App\Modules\Purchase\Models\Vendor::withoutGlobalScopes()
            ->where('name', 'like', "%{$vendorName}%")
            ->orWhere('company_name', 'like', "%{$vendorName}%")
            ->first();

        return $vendor ? $vendor->id : null;
    }

    /**
     * Display users list.
     */
    public function users(): View
    {
        $users = \App\Models\User::withoutGlobalScopes()
            ->with(['roles', 'stores', 'store'])
            ->latest()
            ->paginate(20);
        return view('multistore::superadmin.users.index', compact('users'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function createUser(): View
    {
        $roles = \Spatie\Permission\Models\Role::all();
        $stores = Store::whereNull('deleted_at')->get();
        return view('multistore::superadmin.users.create', compact('roles', 'stores'));
    }

    /**
     * Store a newly created user.
     */
    public function storeUser(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
            'store_id' => 'nullable|exists:stores,id',
        ]);

        $plainPassword = $request->password;

        $userData = [
            'name' => $request->name,
            'email' => $request->email,
            'password' => \Illuminate\Support\Facades\Hash::make($plainPassword),
        ];

        if ($request->has('store_id')) {
            $userData['store_id'] = $request->store_id;
        }

        $user = \App\Models\User::create($userData);

        if ($request->has('roles') && !empty($request->roles)) {
            $roles = \Spatie\Permission\Models\Role::whereIn('id', $request->roles)->get();
            $user->syncRoles($roles);
        }

        // Send credentials email
        try {
            $emailConfigService = app(\App\Services\EmailConfigService::class);
            $emailConfigService->applyEmailConfig();
            \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\UserCredentialsMail($user, $plainPassword));
        } catch (\Exception $e) {
            \Log::error('Failed to send user credentials email: ' . $e->getMessage());
        }

        return redirect()->route('superadmin.users.index')
            ->with('success', 'User created successfully. Credentials have been sent to the user\'s email.');
    }

    /**
     * Show the form for editing the specified user.
     */
    public function editUser(\App\Models\User $user): View
    {
        $roles = \Spatie\Permission\Models\Role::all();
        $stores = Store::whereNull('deleted_at')->get();
        $user->load('roles');
        return view('multistore::superadmin.users.edit', compact('user', 'roles', 'stores'));
    }

    /**
     * Update the specified user.
     */
    public function updateUser(Request $request, \App\Models\User $user): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
            'store_id' => 'nullable|exists:stores,id',
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        if ($request->filled('password')) {
            $user->update([
                'password' => \Illuminate\Support\Facades\Hash::make($request->password),
            ]);
        }

        if ($request->has('store_id')) {
            $user->update(['store_id' => $request->store_id]);
        }

        if ($request->has('roles') && !empty($request->roles)) {
            $roles = \Spatie\Permission\Models\Role::whereIn('id', $request->roles)->get();
            $user->syncRoles($roles);
        } else {
            $user->syncRoles([]);
        }

        return redirect()->route('superadmin.users.index')
            ->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified user.
     */
    public function deleteUser(\App\Models\User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('superadmin.users.index')
                ->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('superadmin.users.index')
            ->with('success', 'User deleted successfully.');
    }

    /**
     * Global search across transactions, stores, and staff.
     */
    public function search(Request $request): View
    {
        $query = $request->get('q', '');
        $results = [
            'stores' => collect(),
            'users' => collect(),
            'transactions' => collect(),
        ];
        
        if ($query) {
            // Search stores
            $results['stores'] = Store::whereNull('deleted_at')
                ->where(function($q) use ($query) {
                    $q->where('name', 'like', "%{$query}%")
                      ->orWhere('code', 'like', "%{$query}%")
                      ->orWhere('address', 'like', "%{$query}%");
                })
                ->limit(10)
                ->get();
            
            // Search users
            $results['users'] = \App\Models\User::withoutGlobalScopes()
                ->where(function($q) use ($query) {
                    $q->where('name', 'like', "%{$query}%")
                      ->orWhere('email', 'like', "%{$query}%");
                })
                ->limit(10)
                ->get();
            
            // Search transactions (sales)
            if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                $results['transactions'] = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->where(function($q) use ($query) {
                        $q->where('invoice_no', 'like', "%{$query}%")
                          ->orWhereHas('customer', function($customerQuery) use ($query) {
                              $customerQuery->where('name', 'like', "%{$query}%")
                                           ->orWhere('phone', 'like', "%{$query}%")
                                           ->orWhere('email', 'like', "%{$query}%");
                          });
                    })
                    ->with(['store', 'customer'])
                    ->limit(10)
                    ->get();
            }
        }
        
        return view('multistore::superadmin.search', compact('query', 'results'));
    }

    /**
     * Export profit/loss as PDF.
     */
    public function exportProfitLossPdf(Request $request): Response
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->endOfMonth()->format('Y-m-d'));
        
        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        
        // Network-wide Revenue (all sales)
        $revenue = 0;
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $revenue = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->whereBetween('created_at', [$start, $end])
                ->sum('grand_total');
        }
        
        // Network-wide Cost (all purchases)
        $cost = 0;
        if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
            $cost = \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                ->whereBetween('created_at', [$start, $end])
                ->sum('grand_total');
        }
        
        // Network-wide Expenses
        $expenses = 0;
        if (class_exists(\App\Modules\Expense\Models\Expense::class)) {
            $expenses = \App\Modules\Expense\Models\Expense::withoutGlobalScopes()
                ->whereBetween('created_at', [$start, $end])
                ->sum('amount');
        }
        
        $grossProfit = $revenue - $cost;
        $netProfit = $grossProfit - $expenses;
        $profitMargin = $revenue > 0 ? ($netProfit / $revenue * 100) : 0;
        
        // Store-wise breakdown
        $storeBreakdown = Store::whereNull('deleted_at')->get()->map(function ($store) use ($start, $end) {
            $storeRevenue = 0;
            $storeCost = 0;
            $storeExpenses = 0;
            
            if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                $storeRevenue = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('grand_total');
            }
            
            if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
                $storeCost = \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('grand_total');
            }
            
            if (class_exists(\App\Modules\Expense\Models\Expense::class)) {
                $storeExpenses = \App\Modules\Expense\Models\Expense::withoutGlobalScopes()
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('amount');
            }
            
            $storeGrossProfit = $storeRevenue - $storeCost;
            $storeNetProfit = $storeGrossProfit - $storeExpenses;
            $storeProfitMargin = $storeRevenue > 0 ? ($storeNetProfit / $storeRevenue * 100) : 0;
            
            return [
                'store' => $store,
                'revenue' => $storeRevenue,
                'cost' => $storeCost,
                'expenses' => $storeExpenses,
                'gross_profit' => $storeGrossProfit,
                'net_profit' => $storeNetProfit,
                'profit_margin' => $storeProfitMargin,
            ];
        });
        
        // Main PMS Store
        $mainPmsRevenue = 0;
        $mainPmsCost = 0;
        $mainPmsExpenses = 0;
        
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $mainPmsRevenue = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->whereNull('store_id')
                ->whereBetween('created_at', [$start, $end])
                ->sum('grand_total');
        }
        
        if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
            $mainPmsCost = \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                ->whereNull('store_id')
                ->whereBetween('created_at', [$start, $end])
                ->sum('grand_total');
        }
        
        if (class_exists(\App\Modules\Expense\Models\Expense::class)) {
            $mainPmsExpenses = \App\Modules\Expense\Models\Expense::withoutGlobalScopes()
                ->whereNull('store_id')
                ->whereBetween('created_at', [$start, $end])
                ->sum('amount');
        }
        
        $mainPmsGrossProfit = $mainPmsRevenue - $mainPmsCost;
        $mainPmsNetProfit = $mainPmsGrossProfit - $mainPmsExpenses;
        $mainPmsProfitMargin = $mainPmsRevenue > 0 ? ($mainPmsNetProfit / $mainPmsRevenue * 100) : 0;
        
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        $companyName = \App\Models\Setting::get('company_name', config('app.name', 'PMS'));
        
        $pdf = Pdf::loadView('multistore::superadmin.analytics.profit-loss-pdf', compact(
            'revenue', 'cost', 'expenses', 'grossProfit', 'netProfit', 'profitMargin',
            'storeBreakdown', 'mainPmsRevenue', 'mainPmsCost', 'mainPmsExpenses',
            'mainPmsGrossProfit', 'mainPmsNetProfit', 'mainPmsProfitMargin',
            'startDate', 'endDate', 'currencySymbol', 'companyName'
        ))->setPaper('a4', 'landscape');
        
        $filename = 'Profit-Loss-Report-' . $startDate . '-to-' . $endDate . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Export profit/loss as Excel.
     */
    public function exportProfitLossExcel(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->endOfMonth()->format('Y-m-d'));
        
        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        
        $currency = \App\Models\Setting::get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
        
        // Prepare data array
        $data = [];
        $summary = [
            'revenue' => 0,
            'cost' => 0,
            'expenses' => 0,
            'gross_profit' => 0,
            'net_profit' => 0,
        ];
        
        // Main PMS Store
        $mainPmsRevenue = 0;
        $mainPmsCost = 0;
        $mainPmsExpenses = 0;
        
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $mainPmsRevenue = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->whereNull('store_id')
                ->whereBetween('created_at', [$start, $end])
                ->sum('grand_total');
        }
        
        if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
            $mainPmsCost = \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                ->whereNull('store_id')
                ->whereBetween('created_at', [$start, $end])
                ->sum('grand_total');
        }
        
        if (class_exists(\App\Modules\Expense\Models\Expense::class)) {
            $mainPmsExpenses = \App\Modules\Expense\Models\Expense::withoutGlobalScopes()
                ->whereNull('store_id')
                ->whereBetween('created_at', [$start, $end])
                ->sum('amount');
        }
        
        $mainPmsGrossProfit = $mainPmsRevenue - $mainPmsCost;
        $mainPmsNetProfit = $mainPmsGrossProfit - $mainPmsExpenses;
        $mainPmsProfitMargin = $mainPmsRevenue > 0 ? ($mainPmsNetProfit / $mainPmsRevenue * 100) : 0;
        
        if ($mainPmsRevenue > 0 || $mainPmsCost > 0 || $mainPmsExpenses > 0) {
            $data[] = [
                'Main PMS Store',
                $currencySymbol . number_format($mainPmsRevenue, 2),
                $currencySymbol . number_format($mainPmsCost, 2),
                $currencySymbol . number_format($mainPmsExpenses, 2),
                $currencySymbol . number_format($mainPmsGrossProfit, 2),
                $currencySymbol . number_format($mainPmsNetProfit, 2),
                number_format($mainPmsProfitMargin, 2) . '%',
            ];
            
            $summary['revenue'] += $mainPmsRevenue;
            $summary['cost'] += $mainPmsCost;
            $summary['expenses'] += $mainPmsExpenses;
            $summary['gross_profit'] += $mainPmsGrossProfit;
            $summary['net_profit'] += $mainPmsNetProfit;
        }
        
        // Store breakdown
        Store::whereNull('deleted_at')->get()->each(function ($store) use ($start, $end, $currencySymbol, &$data, &$summary) {
            $storeRevenue = 0;
            $storeCost = 0;
            $storeExpenses = 0;
            
            if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                $storeRevenue = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('grand_total');
            }
            
            if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
                $storeCost = \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('grand_total');
            }
            
            if (class_exists(\App\Modules\Expense\Models\Expense::class)) {
                $storeExpenses = \App\Modules\Expense\Models\Expense::withoutGlobalScopes()
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('amount');
            }
            
            $storeGrossProfit = $storeRevenue - $storeCost;
            $storeNetProfit = $storeGrossProfit - $storeExpenses;
            $storeProfitMargin = $storeRevenue > 0 ? ($storeNetProfit / $storeRevenue * 100) : 0;
            
            $data[] = [
                $store->name,
                $currencySymbol . number_format($storeRevenue, 2),
                $currencySymbol . number_format($storeCost, 2),
                $currencySymbol . number_format($storeExpenses, 2),
                $currencySymbol . number_format($storeGrossProfit, 2),
                $currencySymbol . number_format($storeNetProfit, 2),
                number_format($storeProfitMargin, 2) . '%',
            ];
            
            $summary['revenue'] += $storeRevenue;
            $summary['cost'] += $storeCost;
            $summary['expenses'] += $storeExpenses;
            $summary['gross_profit'] += $storeGrossProfit;
            $summary['net_profit'] += $storeNetProfit;
        });
        
        $export = new ProfitLossExport($data, $summary);
        $filename = 'Profit-Loss-Report-' . $startDate . '-to-' . $endDate . '.xlsx';
        return Excel::download($export, $filename);
    }
}
