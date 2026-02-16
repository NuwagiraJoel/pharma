<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\MultiStore\Models\Store;
use App\Modules\Pos\Models\Product;

class CheckStoreProducts extends Command
{
    protected $signature = 'store:check-products {store_code}';
    protected $description = 'Check products for a specific store';

    public function handle()
    {
        $storeCode = $this->argument('store_code');
        
        if ($storeCode === 'all') {
            // Show all stores and their product counts
            $this->info("=== ALL STORES PRODUCT COUNT ===");
            $this->newLine();
            
            $stores = Store::all();
            foreach ($stores as $store) {
                $count = Product::withoutGlobalScopes()
                    ->where('store_id', $store->id)
                    ->count();
                $this->line("{$store->name} (Code: {$store->code}, ID: {$store->id}): {$count} products");
            }
            
            // Check for products with null store_id
            $nullCount = Product::withoutGlobalScopes()
                ->whereNull('store_id')
                ->count();
            if ($nullCount > 0) {
                $this->warn("Products with NULL store_id: {$nullCount}");
            }
            
            return 0;
        }
        
        $store = Store::where('code', $storeCode)->first();
        
        if (!$store) {
            $this->error("Store with code '{$storeCode}' not found!");
            $this->info("Use 'php artisan store:check-products all' to see all stores");
            return 1;
        }
        
        $this->info("Store: {$store->name} (ID: {$store->id}, Code: {$store->code})");
        $this->newLine();
        
        // Check products without global scopes
        $products = Product::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->get();
        
        $this->info("Total Products: " . $products->count());
        $this->newLine();
        
        if ($products->count() > 0) {
            $this->info("Sample Products:");
            foreach ($products->take(10) as $product) {
                $this->line("  - {$product->name} (ID: {$product->id}, Store ID: {$product->store_id})");
            }
        } else {
            $this->warn("No products found for this store!");
        }
        
        return 0;
    }
}

