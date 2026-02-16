<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Modules\Pos\Models\Product;
use App\Modules\Pos\Models\ProductBatch;
use Illuminate\Support\Facades\DB;

class RemoveProductsWithoutBatches extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:remove-without-batches 
                            {--dry-run : Show what would be deleted without actually deleting}
                            {--force : Force deletion without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove all products that do not have any batch records';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Scanning for products without batches...');

        // Get all products that don't have any batches
        $productsWithoutBatches = Product::withoutGlobalScopes()
            ->whereDoesntHave('batches')
            ->get();

        if ($productsWithoutBatches->isEmpty()) {
            $this->info('✅ No products without batches found. All products have batch records.');
            return 0;
        }

        $count = $productsWithoutBatches->count();
        $this->warn("Found {$count} product(s) without batches:");

        // Display products
        $tableData = [];
        foreach ($productsWithoutBatches as $product) {
            $tableData[] = [
                'ID' => $product->id,
                'Name' => $product->name,
                'SKU' => $product->sku ?? 'N/A',
                'Barcode' => $product->barcode ?? 'N/A',
                'Stock' => $product->stock,
                'Store ID' => $product->store_id ?? 'N/A',
            ];
        }

        $this->table(['ID', 'Name', 'SKU', 'Barcode', 'Stock', 'Store ID'], $tableData);

        if ($this->option('dry-run')) {
            $this->info('🔍 DRY RUN: No products were deleted. Remove --dry-run to actually delete.');
            return 0;
        }

        if (!$this->option('force')) {
        if (!app()->runningUnitTests()) {
            if (!$this->confirm("⚠️  Are you sure you want to delete {$count} product(s) without batches? This cannot be undone!")) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }
        }

        $this->info('Deleting products without batches...');

        DB::transaction(function () use ($productsWithoutBatches) {
            foreach ($productsWithoutBatches as $product) {
                // Delete related records first
                \App\Modules\Pos\Models\SaleItem::where('product_id', $product->id)->delete();
                
                // Delete the product
                $product->delete();
            }
        });

        $this->info("✅ Successfully deleted {$count} product(s) without batches.");

        return 0;
    }
}
