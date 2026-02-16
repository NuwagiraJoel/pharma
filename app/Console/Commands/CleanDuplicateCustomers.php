<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Modules\Pos\Models\Customer;
use Illuminate\Support\Facades\DB;

class CleanDuplicateCustomers extends Command
{
    protected $signature = 'customers:clean-duplicates {--dry-run : Show what would be deleted without actually deleting}';
    protected $description = 'Remove duplicate customers (keeps the first one, deletes duplicates)';

    public function handle()
    {
        $dryRun = $this->option('dry-run');
        
        if ($dryRun) {
            $this->info('🔍 DRY RUN MODE - No changes will be made');
            $this->newLine();
        }
        
        // Find duplicates by name+phone combination
        $duplicates = DB::table('customers')
            ->select('name', 'phone', DB::raw('COUNT(*) as count'), DB::raw('GROUP_CONCAT(id ORDER BY id) as ids'))
            ->whereNotNull('name')
            ->groupBy('name', 'phone')
            ->having('count', '>', 1)
            ->get();
        
        if ($duplicates->isEmpty()) {
            $this->info('✅ No duplicate customers found!');
            return 0;
        }
        
        $this->warn("Found {$duplicates->count()} duplicate customer groups:");
        $this->newLine();
        
        $totalToDelete = 0;
        $toDelete = [];
        
        foreach ($duplicates as $dup) {
            $ids = explode(',', $dup->ids);
            $keepId = $ids[0]; // Keep the first (oldest) customer
            $deleteIds = array_slice($ids, 1); // Delete the rest
            
            $this->line("  - {$dup->name} ({$dup->phone}): {$dup->count} records");
            $this->line("    Keep ID: {$keepId}");
            $this->line("    Delete IDs: " . implode(', ', $deleteIds));
            
            $totalToDelete += count($deleteIds);
            $toDelete = array_merge($toDelete, $deleteIds);
        }
        
        $this->newLine();
        $this->info("Total duplicate records to delete: {$totalToDelete}");
        
        if ($dryRun) {
            $this->newLine();
            $this->comment('Run without --dry-run to actually delete duplicates');
            return 0;
        }
        
        if (!app()->runningUnitTests()) {
            if (!$this->confirm('Do you want to delete these duplicate customers?', true)) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }
        
        // Delete duplicates (keep the first one of each group)
        $deleted = 0;
        foreach ($duplicates as $dup) {
            $ids = explode(',', $dup->ids);
            $keepId = $ids[0];
            $deleteIds = array_slice($ids, 1);
            
            // Check if any of the duplicates to delete have sales
            $hasSales = DB::table('sales')
                ->whereIn('customer_id', $deleteIds)
                ->exists();
            
            if ($hasSales) {
                // If duplicates have sales, update sales to point to the kept customer
                DB::table('sales')
                    ->whereIn('customer_id', $deleteIds)
                    ->update(['customer_id' => $keepId]);
            }
            
            // Delete duplicate customers
            $deleted += Customer::withoutGlobalScopes()
                ->whereIn('id', $deleteIds)
                ->delete();
        }
        
        $this->newLine();
        $this->info("✅ Successfully deleted {$deleted} duplicate customer(s)!");
        $this->info("✅ Kept the first customer of each duplicate group");
        
        return 0;
    }
}
