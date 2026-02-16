<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\MultiStore\Models\Store;
use Illuminate\Support\Facades\DB;

class CheckStoreSales extends Command
{
    protected $signature = 'stores:check-sales {--days=30 : Number of days to check}';
    protected $description = 'Check sales data for each store';

    public function handle()
    {
        $days = (int) $this->option('days');
        $dateFrom = now()->subDays($days)->format('Y-m-d');
        $dateTo = now()->format('Y-m-d');
        
        $this->info("Checking sales from {$dateFrom} to {$dateTo}");
        $this->newLine();
        
        // Check all sales first
        $totalSales = DB::table('sales')
            ->whereNull('voided_at')
            ->count();
        
        $salesWithStoreId = DB::table('sales')
            ->whereNull('voided_at')
            ->whereNotNull('store_id')
            ->count();
        
        $salesWithoutStoreId = DB::table('sales')
            ->whereNull('voided_at')
            ->whereNull('store_id')
            ->count();
        
        $this->info("Total Sales (all time): {$totalSales}");
        $this->info("Sales with store_id: {$salesWithStoreId}");
        $this->info("Sales without store_id: {$salesWithoutStoreId}");
        $this->newLine();
        
        // Check recent sales
        $recentSales = DB::table('sales')
            ->whereNull('voided_at')
            ->whereBetween('created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->select('id', 'invoice_no', 'grand_total', 'store_id', 'created_at')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        
        $this->info("Recent Sales (last {$days} days): {$recentSales->count()}");
        if ($recentSales->count() > 0) {
            $this->table(
                ['ID', 'Invoice', 'Amount', 'Store ID', 'Date'],
                $recentSales->map(function($s) {
                    return [
                        $s->id,
                        $s->invoice_no,
                        number_format($s->grand_total, 2),
                        $s->store_id ?? 'NULL',
                        $s->created_at,
                    ];
                })->toArray()
            );
        }
        $this->newLine();
        
        // Check each store
        $stores = Store::all();
        $this->info("Store-wise Sales (last {$days} days):");
        $this->newLine();
        
        // Test with Carbon dates (like the dashboard does)
        $dateFromStart = \Carbon\Carbon::parse($dateFrom)->startOfDay();
        $dateToEnd = \Carbon\Carbon::parse($dateTo)->endOfDay();
        
        $this->comment("Using date range: {$dateFromStart} to {$dateToEnd}");
        $this->newLine();
        
        foreach ($stores as $store) {
            // Test with string dates
            $salesString = DB::table('sales')
                ->whereNull('voided_at')
                ->where('store_id', $store->id)
                ->whereBetween('created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
                ->sum('grand_total');
            
            $countString = DB::table('sales')
                ->whereNull('voided_at')
                ->where('store_id', $store->id)
                ->whereBetween('created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
                ->count();
            
            // Test with Carbon dates
            $salesCarbon = DB::table('sales')
                ->whereNull('voided_at')
                ->where('store_id', $store->id)
                ->whereBetween('created_at', [$dateFromStart, $dateToEnd])
                ->sum('grand_total');
            
            $countCarbon = DB::table('sales')
                ->whereNull('voided_at')
                ->where('store_id', $store->id)
                ->whereBetween('created_at', [$dateFromStart, $dateToEnd])
                ->count();
            
            $this->line("  {$store->name} (ID: {$store->id}):");
            $this->line("    String dates: {$countString} transactions, Total: " . number_format($salesString, 2));
            $this->line("    Carbon dates: {$countCarbon} transactions, Total: " . number_format($salesCarbon, 2));
        }
        
        return 0;
    }
}

