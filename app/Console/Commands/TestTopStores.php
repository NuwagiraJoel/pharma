<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\MultiStore\Models\Store;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TestTopStores extends Command
{
    protected $signature = 'test:top-stores';
    protected $description = 'Test top performing stores query';

    public function handle()
    {
        $dateFrom = now()->subDays(30)->format('Y-m-d');
        $dateTo = now()->format('Y-m-d');
        
        $dateFromStart = Carbon::parse($dateFrom)->startOfDay();
        $dateToEnd = Carbon::parse($dateTo)->endOfDay();
        
        $this->info("Date Range: {$dateFromStart} to {$dateToEnd}");
        $this->newLine();
        
        $stores = Store::active()
            ->withCount('users')
            ->get()
            ->map(function ($store) use ($dateFromStart, $dateToEnd) {
                $store->sales_total = DB::table('sales')
                    ->whereNull('voided_at')
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$dateFromStart, $dateToEnd])
                    ->sum('grand_total');
                $store->transactions_count = DB::table('sales')
                    ->whereNull('voided_at')
                    ->where('store_id', $store->id)
                    ->whereBetween('created_at', [$dateFromStart, $dateToEnd])
                    ->count();
                return $store;
            })
            ->sortByDesc('sales_total')
            ->take(10)
            ->values();
        
        $this->info("Top Performing Stores:");
        $this->newLine();
        
        foreach ($stores as $index => $store) {
            $this->line(($index + 1) . ". {$store->name} (ID: {$store->id})");
            $this->line("   Transactions: {$store->transactions_count}");
            $this->line("   Sales Total: " . number_format($store->sales_total, 2));
            $this->newLine();
        }
        
        return 0;
    }
}

