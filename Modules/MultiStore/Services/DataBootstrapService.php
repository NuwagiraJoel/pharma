<?php

namespace Modules\MultiStore\Services;

use Modules\MultiStore\Models\Store;
use Illuminate\Support\Collection;

/**
 * Data Bootstrap Service
 * 
 * Centralizes data aggregation logic for the Multi-Store Control Hub.
 * Automatically detects and aggregates data from Main PMS Store and all branch stores.
 */
class DataBootstrapService
{
    /**
     * Check if this is a fresh Multi-Store installation
     */
    public static function isFreshInstall(): bool
    {
        return Store::whereNull('deleted_at')->count() === 0;
    }

    /**
     * Get network-wide sales statistics
     */
    public static function getNetworkSales(int $days = 30): array
    {
        $dateFrom = now()->subDays($days);
        $isFreshInstall = self::isFreshInstall();
        
        $sales = 0;
        $transactions = 0;
        
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $salesQuery = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->where('created_at', '>=', $dateFrom);
            
            if ($isFreshInstall) {
                $salesQuery->whereNull('store_id');
            }
            
            $sales = $salesQuery->sum('grand_total');
            $transactions = $salesQuery->count();
        }
        
        return [
            'sales' => $sales,
            'transactions' => $transactions,
        ];
    }

    /**
     * Get network-wide balance
     */
    public static function getNetworkBalance(): array
    {
        $isFreshInstall = self::isFreshInstall();
        
        $balance = 0;
        $cash = 0;
        
        if (class_exists(\App\Models\CashStore::class)) {
            $cashStoresQuery = \App\Models\CashStore::withoutGlobalScopes();
            
            if ($isFreshInstall) {
                $cashStoresQuery->whereNull('store_id');
            }
            
            $cashStores = $cashStoresQuery->get();
            
            foreach ($cashStores as $cashStore) {
                $balance += $cashStore->total_balance;
                $cash += $cashStore->store_cash ?? 0;
            }
        }
        
        return [
            'balance' => $balance,
            'cash' => $cash,
        ];
    }

    /**
     * Get global low stock count
     */
    public static function getLowStockCount(): int
    {
        $isFreshInstall = self::isFreshInstall();
        
        if (!class_exists(\App\Modules\Pos\Models\Product::class)) {
            return 0;
        }
        
        $lowStockQuery = \App\Modules\Pos\Models\Product::withoutGlobalScopes()
            ->where('is_active', true)
            ->whereRaw('stock <= low_stock_threshold')
            ->where('stock', '>', 0);
        
        if ($isFreshInstall) {
            $lowStockQuery->whereNull('store_id');
        }
        
        return $lowStockQuery->count();
    }

    /**
     * Get sales by branch
     */
    public static function getBranchSales(int $days = 7): Collection
    {
        $dateFrom = now()->subDays($days);
        $isFreshInstall = self::isFreshInstall();
        $branchSales = collect();
        
        if ($isFreshInstall) {
            // Fresh install: Only show Main PMS store data
            if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                $mainPmsSales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                    ->whereNull('voided_at')
                    ->whereNull('store_id')
                    ->where('created_at', '>=', $dateFrom)
                    ->sum('grand_total');
                
                $branchSales->push([
                    'store' => (object)['name' => 'Main PMS Store', 'code' => 'MAIN', 'id' => null],
                    'sales' => (float)($mainPmsSales ?? 0)
                ]);
            }
        } else {
            // After stores created: Show all active stores
            $stores = Store::whereNull('deleted_at')->get();
            
            if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
                foreach ($stores as $store) {
                    $sales = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                        ->whereNull('voided_at')
                        ->where('created_at', '>=', $dateFrom)
                        ->where('store_id', $store->id)
                        ->sum('grand_total');
                    
                    $branchSales->push([
                        'store' => $store,
                        'sales' => (float)($sales ?? 0)
                    ]);
                }
            }
        }
        
        return $branchSales;
    }

    /**
     * Get store statistics
     */
    public static function getStoreStats(): array
    {
        $isFreshInstall = self::isFreshInstall();
        
        $totalStores = Store::whereNull('deleted_at')->count();
        $activeStores = Store::whereNull('deleted_at')->where('is_active', true)->count();
        
        if ($isFreshInstall) {
            $activeStores = 1; // Main PMS store
            $totalStores = 1; // Main PMS store
        }
        
        return [
            'total_stores' => $totalStores,
            'active_stores' => $activeStores,
            'total_transfers' => \Modules\MultiStore\Models\StockTransfer::count(),
            'pending_transfers' => \Modules\MultiStore\Models\StockTransfer::where('status', 'pending')->count(),
        ];
    }

    /**
     * Get revenue vs cost analysis
     */
    public static function getRevenueVsCost(int $days = 7): array
    {
        $dateFrom = now()->subDays($days);
        $isFreshInstall = self::isFreshInstall();
        
        $revenue = 0;
        $cost = 0;
        
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $revenueQuery = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->where('created_at', '>=', $dateFrom);
            
            if ($isFreshInstall) {
                $revenueQuery->whereNull('store_id');
            }
            
            $revenue = $revenueQuery->sum('grand_total');
        }
        
        if (class_exists(\App\Modules\Purchase\Models\Purchase::class)) {
            $costQuery = \App\Modules\Purchase\Models\Purchase::withoutGlobalScopes()
                ->where('created_at', '>=', $dateFrom);
            
            if ($isFreshInstall) {
                $costQuery->whereNull('store_id');
            }
            
            $cost = $costQuery->sum('grand_total');
        }
        
        $netProfit = $revenue - $cost;
        
        return [
            'revenue' => $revenue,
            'cost' => $cost,
            'net_profit' => $netProfit,
        ];
    }

    /**
     * Get recent activity feed
     */
    public static function getRecentActivity(int $limit = 4): array
    {
        $isFreshInstall = self::isFreshInstall();
        $activities = [];
        
        // High-value sales
        if (class_exists(\App\Modules\Pos\Models\Sale::class)) {
            $highValueSalesQuery = \App\Modules\Pos\Models\Sale::withoutGlobalScopes()
                ->whereNull('voided_at')
                ->where('grand_total', '>=', 1000);
            
            if ($isFreshInstall) {
                $highValueSalesQuery->whereNull('store_id');
            }
            
            $highValueSales = $highValueSalesQuery->latest()->take($limit)->get();
            
            foreach ($highValueSales as $sale) {
                $storeName = 'Main PMS';
                if ($sale->store_id && !$isFreshInstall) {
                    $store = Store::find($sale->store_id);
                    $storeName = $store ? $store->name : 'Unknown Store';
                }
                
                $activities[] = [
                    'type' => 'sale',
                    'message' => "High-Value Sale at {$storeName}: {$sale->invoice_no} - " . number_format($sale->grand_total, 2),
                    'time' => $sale->created_at->diffForHumans(),
                    'timestamp' => $sale->created_at->timestamp,
                    'icon' => 'dollar'
                ];
            }
        }
        
        // New stores
        if (!$isFreshInstall) {
            $newStores = Store::whereNull('deleted_at')->latest()->take(2)->get();
            
            foreach ($newStores as $store) {
                $activities[] = [
                    'type' => 'store',
                    'message' => 'New Store Added: ' . $store->name,
                    'time' => $store->created_at->diffForHumans(),
                    'timestamp' => $store->created_at->timestamp,
                    'icon' => 'building'
                ];
            }
        }
        
        // Sort by timestamp (newest first) and take top N
        usort($activities, function($a, $b) {
            return ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0);
        });
        
        return array_slice($activities, 0, $limit);
    }
}

