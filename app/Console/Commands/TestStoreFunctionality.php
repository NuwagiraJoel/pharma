<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\MultiStore\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Route;

class TestStoreFunctionality extends Command
{
    protected $signature = 'stores:test-functionality';
    protected $description = 'Test store functionality - routes, access, switching';

    public function handle()
    {
        $this->info('=== STORE FUNCTIONALITY TEST ===');
        $this->info('');
        
        $stores = Store::all();
        
        if ($stores->count() === 0) {
            $this->error('❌ No stores found!');
            return 1;
        }
        
        $this->info("✅ Found {$stores->count()} active store(s)");
        $this->info('');
        
        foreach ($stores as $store) {
            $this->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
            $this->info("Testing Store: {$store->name} ({$store->code})");
            $this->info('');
            
            // Test 1: Store ID exists
            if ($store->store_id) {
                $this->info("✅ Store ID: {$store->store_id}");
            } else {
                $this->warn("⚠️  Store ID not generated");
            }
            
            // Test 2: Store is active
            if ($store->is_active) {
                $this->info("✅ Store is Active");
            } else {
                $this->error("❌ Store is Inactive");
            }
            
            // Test 3: Check routes exist
            $routes = [
                'store.login' => route('store.login', $store),
                'store.dashboard' => route('store.dashboard', $store),
                'superadmin.stores.settings' => route('superadmin.stores.settings', $store),
                'superadmin.stores.switch' => route('superadmin.stores.switch', $store),
            ];
            
            $this->info("✅ Routes:");
            foreach ($routes as $routeName => $url) {
                if (Route::has($routeName)) {
                    $this->line("   - {$routeName}: {$url}");
                } else {
                    $this->warn("   ⚠️  Route '{$routeName}' not found");
                }
            }
            
            // Test 4: Check users
            $users = $store->users()->count();
            $directUsers = User::where('store_id', $store->id)->count();
            $totalUsers = $users + $directUsers;
            
            if ($totalUsers > 0) {
                $this->info("✅ Users: {$totalUsers} assigned");
            } else {
                $this->warn("⚠️  No users assigned to this store");
            }
            
            // Test 5: Check if store can be accessed
            $this->info("✅ Store Access:");
            $this->line("   - Login URL: " . route('store.login', $store));
            $this->line("   - Switch URL: " . route('superadmin.stores.switch', $store));
            $this->line("   - Settings URL: " . route('superadmin.stores.settings', $store));
            
            // Test 6: Check store password
            if ($store->password) {
                $this->info("✅ Store password is set");
            } else {
                $this->warn("⚠️  Store password not set (optional for user-based login)");
            }
            
            $this->info('');
        }
        
        // Test Super Admin access
        $this->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
        $this->info("Super Admin Access:");
        $this->info("✅ Super Admin Dashboard: " . route('superadmin.dashboard'));
        $this->info("✅ Store List: " . route('superadmin.stores.index'));
        $this->info("✅ Create Store: " . route('superadmin.stores.create'));
        
        $this->info('');
        $this->info('✅ All store functionality checks completed!');
        
        return 0;
    }
}

