<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Modules\Pos\Models\Sale;
use App\Modules\Pos\Models\SaleItem;
use App\Modules\Pos\Models\Product;
use App\Modules\Pos\Models\ProductBatch;
use App\Modules\Pos\Models\Customer;
use App\Modules\Pos\Models\Payment;
use App\Modules\Purchase\Models\Purchase;
use App\Modules\Purchase\Models\PurchaseItem;
use App\Modules\Purchase\Models\Vendor;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Prescription\Models\Doctor;
use App\Models\CashStore;
use App\Models\CashStoreHistory;

class ClearDemoData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:clear {--confirm : Skip confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear all demo/test data while preserving system data (settings, users, stores, roles, menus)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if (!$this->option('confirm')) {
        if (!app()->runningUnitTests()) {
            if (!$this->confirm('This will delete ALL demo/test data. Are you sure?', true)) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }
        }

        $this->info('Clearing demo data...');
        $this->newLine();

        DB::beginTransaction();
        try {
            // 1. Clear Sales and related data
            $this->info('Clearing sales data...');
            SaleItem::query()->delete();
            Sale::query()->delete();
            $this->info('✓ Sales cleared');

            // 2. Clear Purchases and related data
            $this->info('Clearing purchase data...');
            PurchaseItem::query()->delete();
            Purchase::query()->delete();
            $this->info('✓ Purchases cleared');

            // 3. Clear Payments
            $this->info('Clearing payment data...');
            Payment::query()->delete();
            $this->info('✓ Payments cleared');

            // 4. Clear Prescriptions
            $this->info('Clearing prescription data...');
            Prescription::query()->delete();
            $this->info('✓ Prescriptions cleared');

            // 5. Clear Product Batches
            $this->info('Clearing product batches...');
            ProductBatch::query()->delete();
            $this->info('✓ Product batches cleared');

            // 6. Clear Products (but keep categories)
            $this->info('Clearing products...');
            Product::query()->update(['stock' => 0]);
            Product::query()->delete();
            $this->info('✓ Products cleared');

            // 7. Clear Customers
            $this->info('Clearing customers...');
            Customer::query()->delete();
            $this->info('✓ Customers cleared');

            // 8. Clear Vendors
            $this->info('Clearing vendors...');
            Vendor::query()->delete();
            $this->info('✓ Vendors cleared');

            // 9. Clear Doctors
            $this->info('Clearing doctors...');
            Doctor::query()->delete();
            $this->info('✓ Doctors cleared');

            // 10. Reset Cash Store balances to zero
            $this->info('Resetting cash store balances...');
            CashStoreHistory::query()->delete();
            CashStore::query()->update([
                'store_cash' => 0,
                'bank_balance' => 0,
                'mfs_balance' => 0,
            ]);
            $this->info('✓ Cash store balances reset');

            DB::commit();

            $this->newLine();
            $this->info('✓ All demo data cleared successfully!');
            $this->info('');
            $this->info('Preserved data:');
            $this->info('  - Settings (company logo, currency, etc.)');
            $this->info('  - Users (including Super Admin)');
            $this->info('  - Stores (including Default Store)');
            $this->info('  - Roles and Permissions');
            $this->info('  - Menus');
            $this->info('  - Languages');
            $this->info('  - Categories');

            return 0;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Error clearing demo data: ' . $e->getMessage());
            return 1;
        }
    }
}
