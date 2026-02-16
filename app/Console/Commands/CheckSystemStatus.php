<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Menu;
use Spatie\Permission\Models\Role;
use Modules\MultiStore\Models\Store;

class CheckSystemStatus extends Command
{
    protected $signature = 'system:check-status';
    protected $description = 'Check system status - users, roles, stores, menus';

    public function handle()
    {
        $this->info('=== SYSTEM STATUS CHECK ===');
        $this->info('');
        
        // Check Users
        $this->info('📋 USERS:');
        $users = User::all();
        if ($users->count() > 0) {
            foreach ($users as $user) {
                $roles = $user->roles->pluck('name')->join(', ');
                $this->line("  - {$user->email} ({$user->name}) - Roles: {$roles}");
            }
        } else {
            $this->error('  No users found!');
        }
        $this->info('');
        
        // Check Roles
        $this->info('👥 ROLES:');
        $roles = Role::all();
        if ($roles->count() > 0) {
            foreach ($roles as $role) {
                $userCount = $role->users()->count();
                $this->line("  - {$role->name} ({$userCount} users)");
            }
        } else {
            $this->error('  No roles found!');
        }
        $this->info('');
        
        // Check Stores
        $this->info('🏪 STORES:');
        $stores = Store::all();
        if ($stores->count() > 0) {
            foreach ($stores as $store) {
                $userCount = $store->users()->count();
                $default = $store->is_default ? ' (DEFAULT)' : '';
                $active = $store->is_active ? 'Active' : 'Inactive';
                $this->line("  - {$store->name} ({$store->code}) - {$active} - {$userCount} users{$default}");
            }
        } else {
            $this->warn('  No stores found!');
        }
        $this->info('');
        
        // Check Menus
        $this->info('📑 MENUS:');
        $menus = Menu::whereNull('parent_id')->orderBy('order')->get();
        if ($menus->count() > 0) {
            foreach ($menus as $menu) {
                $permission = $menu->permission ? " [Permission: {$menu->permission}]" : '';
                $this->line("  - {$menu->name}{$permission}");
                $children = $menu->children()->orderBy('order')->get();
                foreach ($children as $child) {
                    $childPermission = $child->permission ? " [Permission: {$child->permission}]" : '';
                    $this->line("    └─ {$child->name}{$childPermission}");
                }
            }
        } else {
            $this->error('  No menus found! Run: php artisan db:seed --class=MenuSeeder');
        }
        $this->info('');
        
        // Check Current User Permissions
        $this->info('🔐 CURRENT USER PERMISSIONS:');
        $currentUser = User::where('email', 'admin@pms.com')->first();
        if ($currentUser) {
            $this->line("  User: {$currentUser->email}");
            $this->line("  Roles: " . $currentUser->roles->pluck('name')->join(', '));
            $this->line("  Direct Permissions: " . $currentUser->permissions->pluck('name')->join(', ') ?: 'None');
            $this->line("  All Permissions (via roles): " . $currentUser->getAllPermissions()->pluck('name')->join(', '));
        } else {
            $this->warn('  admin@pms.com not found!');
        }
        
        return 0;
    }
}

