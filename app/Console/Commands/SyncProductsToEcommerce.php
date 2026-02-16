<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Modules\Pos\Models\Product;
use App\Modules\Ecommerce\Models\EcommerceProduct;
use Illuminate\Support\Facades\DB;

class SyncProductsToEcommerce extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ecommerce:sync-products {--force : Force sync even if EcommerceProduct already exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync all active Main Store products to Ecommerce';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Syncing products to Ecommerce...');

        // Check if Ecommerce module is available
        if (!class_exists(EcommerceProduct::class)) {
            $this->error('Ecommerce module is not installed or not available.');
            return 1;
        }

        // Get all active Main Store products (store_id is null or 1)
        $products = Product::withoutGlobalScopes()
            ->where(function($q) {
                $q->whereNull('store_id')
                  ->orWhere('store_id', 1);
            })
            ->where('is_active', true)
            ->get();

        $this->info("Found {$products->count()} active Main Store products to sync.");

        $synced = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($products as $product) {
            try {
                $exists = EcommerceProduct::where('product_id', $product->id)->exists();
                
                if ($exists && !$this->option('force')) {
                    $skipped++;
                    continue;
                }

                EcommerceProduct::updateOrCreate(
                    ['product_id' => $product->id],
                    [
                        'is_active' => true,
                        'is_featured' => false,
                        'sort_order' => 0,
                    ]
                );

                $synced++;
            } catch (\Exception $e) {
                $errors++;
                $this->warn("Failed to sync product {$product->id} ({$product->name}): " . $e->getMessage());
            }
        }

        $this->info("✅ Sync completed!");
        $this->info("   Synced: {$synced}");
        $this->info("   Skipped: {$skipped}");
        if ($errors > 0) {
            $this->warn("   Errors: {$errors}");
        }

        return 0;
    }
}

