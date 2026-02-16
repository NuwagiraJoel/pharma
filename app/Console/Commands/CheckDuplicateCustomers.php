<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Modules\Pos\Models\Customer;
use Illuminate\Support\Facades\DB;

class CheckDuplicateCustomers extends Command
{
    protected $signature = 'customers:check-duplicates {name?}';
    protected $description = 'Check for duplicate customers by name or phone';

    public function handle()
    {
        $name = $this->argument('name');
        
        if ($name) {
            $this->info("Checking customers with name containing '{$name}'...");
            $customers = Customer::withoutGlobalScopes()
                ->where('name', 'like', "%{$name}%")
                ->get(['id', 'name', 'phone', 'email', 'store_id', 'created_at']);
        } else {
            $this->info("Checking for duplicate customers...");
            // Find duplicates by name and phone combination
            $duplicates = DB::table('customers')
                ->select('name', 'phone', DB::raw('COUNT(*) as count'))
                ->whereNotNull('name')
                ->groupBy('name', 'phone')
                ->having('count', '>', 1)
                ->get();
            
            if ($duplicates->isEmpty()) {
                $this->info("No duplicates found by name+phone combination.");
            } else {
                $this->warn("Found duplicate customers:");
                foreach ($duplicates as $dup) {
                    $this->line("  - {$dup->name} ({$dup->phone}): {$dup->count} records");
                }
            }
            
            $customers = Customer::withoutGlobalScopes()
                ->where('name', 'like', '%Ayaan%')
                ->get(['id', 'name', 'phone', 'email', 'store_id', 'created_at']);
        }
        
        $this->newLine();
        $this->info("Total found: " . $customers->count());
        $this->newLine();
        
        if ($customers->count() > 0) {
            $this->table(
                ['ID', 'Name', 'Phone', 'Email', 'Store ID', 'Created At'],
                $customers->map(function($c) {
                    return [
                        $c->id,
                        $c->name,
                        $c->phone ?? 'N/A',
                        $c->email ?? 'N/A',
                        $c->store_id ?? 'NULL',
                        $c->created_at->format('Y-m-d H:i'),
                    ];
                })->toArray()
            );
        }
        
        return 0;
    }
}

