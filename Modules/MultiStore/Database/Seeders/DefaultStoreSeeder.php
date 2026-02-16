<?php

namespace Modules\MultiStore\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\MultiStore\Models\Store;
use Illuminate\Support\Facades\DB;

class DefaultStoreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Creates the Main PMS Store automatically on module installation.
     * This store represents the original PMS installation and aggregates
     * all existing data (where store_id IS NULL).
     */
    public function run(): void
    {
        // Check if any store already exists (to prevent duplicate seeding)
        if (Store::whereNull('deleted_at')->count() > 0) {
            $this->command->info('Stores already exist. Skipping DefaultStoreSeeder.');
            return;
        }

        // Create Main PMS Store
        // This store represents the original PMS installation
        // All existing data (where store_id IS NULL) belongs to this store
        Store::create([
            'name' => 'Main PMS Store',
            'code' => 'MAIN',
            'address' => 'Main Pharmacy Location',
            'phone' => null,
            'email' => null,
            'manager_name' => null,
            'is_active' => true,
            'is_default' => true, // This is the default store
        ]);

        $this->command->info('✅ Main PMS Store created successfully.');
        $this->command->info('   All existing data (where store_id IS NULL) is now associated with this store.');
    }
}

