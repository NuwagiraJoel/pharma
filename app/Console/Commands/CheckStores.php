<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\MultiStore\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CheckStores extends Command
{
    protected $signature = 'stores:check';
    protected $description = 'Check all stores and their functionality';

    public function handle()
    {
        $this->info('=== STORE FUNCTIONALITY CHECK ===');
        $this->info('');
        
        // Get all stores (including soft deleted)
        $stores = Store::withTrashed()->get();
        
        if ($stores->count() === 0) {
            $this->warn('No stores found in the database!');
            return 0;
        }
        
        $this->info("📦 Found {$stores->count()} store(s):");
        $this->info('');
        
        foreach ($stores as $store) {
            $this->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
            $this->info("Store ID: {$store->id}");
            $this->info("Store ID (Unique): " . ($store->store_id ?: 'Not Generated'));
            $this->info("Name: {$store->name}");
            $this->info("Code: {$store->code}");
            $this->info("Status: " . ($store->is_active ? '✅ Active' : '❌ Inactive'));
            $this->info("Default: " . ($store->is_default ? '✅ Yes (Main Store)' : '❌ No'));
            $this->info("Deleted: " . ($store->deleted_at ? '⚠️  Soft Deleted' : '✅ Active'));
            
            // Check users assigned to this store
            $pivotUsers = DB::table('store_user')->where('store_id', $store->id)->count();
            $directUsers = User::where('store_id', $store->id)->count();
            $totalUsers = $pivotUsers + $directUsers;
            
            $this->info("Users: {$totalUsers} (Pivot: {$pivotUsers}, Direct: {$directUsers})");
            
            if ($totalUsers > 0) {
                $this->line("  Assigned Users:");
                // Get users from pivot
                $pivotUserIds = DB::table('store_user')->where('store_id', $store->id)->pluck('user_id');
                $pivotUsersList = User::whereIn('id', $pivotUserIds)->get(['id', 'name', 'email']);
                foreach ($pivotUsersList as $user) {
                    $this->line("    - {$user->email} ({$user->name}) [via pivot]");
                }
                // Get direct users
                $directUsersList = User::where('store_id', $store->id)->get(['id', 'name', 'email']);
                foreach ($directUsersList as $user) {
                    if (!$pivotUserIds->contains($user->id)) {
                        $this->line("    - {$user->email} ({$user->name}) [direct]");
                    }
                }
            }
            
            // Check store password
            $hasPassword = !empty($store->password);
            $this->info("Password: " . ($hasPassword ? '✅ Set' : '⚠️  Not Set'));
            
            // Check store details
            $this->info("Address: " . ($store->address ?: 'Not set'));
            $this->info("Phone: " . ($store->phone ?: 'Not set'));
            $this->info("Email: " . ($store->email ?: 'Not set'));
            $this->info("Manager: " . ($store->manager_name ?: 'Not assigned'));
            
            // Check if store_id is generated
            if (empty($store->store_id)) {
                $this->warn("  ⚠️  Store ID not generated! This may cause routing issues.");
            }
            
            $this->info('');
        }
        
        // Check for default store
        $defaultStore = Store::where('is_default', true)->first();
        if (!$defaultStore) {
            $this->error('❌ No default store found! This is required for the system to work.');
        } else {
            $this->info("✅ Default Store: {$defaultStore->name} ({$defaultStore->code})");
        }
        
        // Check active stores
        $activeStores = Store::where('is_active', true)->count();
        $this->info("✅ Active Stores: {$activeStores}");
        
        // Check if stores can be accessed
        $this->info('');
        $this->info('🔗 Store Access URLs:');
        foreach (Store::where('is_active', true)->get() as $store) {
            $storeId = $store->store_id ?: $store->id;
            $this->line("  - {$store->name}: /superadmin/stores/{$storeId}/switch");
        }
        
        return 0;
    }
}

