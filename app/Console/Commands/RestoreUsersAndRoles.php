<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;
use Modules\MultiStore\Models\Store;

class RestoreUsersAndRoles extends Command
{
    protected $signature = 'system:restore-users-roles';
    protected $description = 'Restore all users and roles to original state with Doctor role added';

    public function handle()
    {
        $this->info('🔄 Restoring users and roles...');
        
        // Reset cached permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create all roles (using firstOrCreate to preserve existing)
        $this->info('Creating roles...');
        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);
        $pharmacist = Role::firstOrCreate(['name' => 'Pharmacist']);
        $doctor = Role::firstOrCreate(['name' => 'Doctor']); // NEW: Only this was added
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $manager = Role::firstOrCreate(['name' => 'manager']);
        $cashier = Role::firstOrCreate(['name' => 'cashier']);
        $accountant = Role::firstOrCreate(['name' => 'accountant']);

        // Get all permissions
        $allPermissions = Permission::all();
        
        // Assign permissions to roles
        $this->info('Assigning permissions to roles...');
        
        // Super Admin - all permissions
        $superAdmin->syncPermissions($allPermissions);
        
        // Admin - all permissions
        $admin->syncPermissions($allPermissions);
        
        // Pharmacist
        $pharmacist->syncPermissions([
            'view-inventory',
            'create-sale',
            'view-sale',
            'products.view',
            'prescriptions.view',
        ]);
        
        // Manager
        $manager->syncPermissions([
            'pos.access',
            'pos.view',
            'purchase.create',
            'purchase.edit',
            'purchase.view',
            'inventory.manage',
            'inventory.view',
            'inventory.edit',
            'products.create',
            'products.edit',
            'products.view',
            'reports.view',
            'prescriptions.create',
            'prescriptions.edit',
            'prescriptions.view',
            'doctors.create',
            'doctors.edit',
            'doctors.view',
        ]);
        
        // Cashier
        $cashier->syncPermissions([
            'pos.access',
            'pos.view',
            'products.view',
            'prescriptions.view',
        ]);
        
        // Accountant
        $accountant->syncPermissions([
            'purchase.view',
            'reports.view',
            'reports.export',
            'products.view',
        ]);
        
        // Doctor (NEW - only this was added)
        $doctor->syncPermissions([
            'prescriptions.create',
            'prescriptions.edit',
            'prescriptions.view',
            'doctors.view',
        ]);

        // Restore default users
        $this->info('Restoring default users...');
        
        // Main admin user (admin@pms.com)
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@pms.com'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('admin'),
                'email_verified_at' => now(),
            ]
        );
        if (!$adminUser->hasRole('Super Admin')) {
            $adminUser->assignRole('Super Admin');
        }
        $this->info("✅ Restored: admin@pms.com");

        // Admin user for MultiStore (admin@pms.com)
        $defaultStore = Store::where('is_default', true)->first();
        if ($defaultStore) {
            $storeAdmin = User::firstOrCreate(
                ['email' => 'admin@pms.com'],
                [
                    'name' => 'Admin',
                    'password' => Hash::make('admin'),
                    'store_id' => $defaultStore->id,
                ]
            );
            if (!$storeAdmin->hasRole('admin')) {
                $storeAdmin->assignRole('admin');
            }
            $this->info("✅ Restored: admin@pms.com");
        }

        // Superadmin user (Multi-Store)
        $superadminUser = User::firstOrCreate(
            ['email' => 'superadmin@ayaantec.com'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('Superadmin_ayaantec'),
                'email_verified_at' => now(),
            ]
        );
        if (!$superadminUser->hasRole('Super Admin')) {
            $superadminUser->assignRole('Super Admin');
        }
        if (!$superadminUser->hasRole('admin')) {
            $superadminUser->assignRole('admin');
        }
        $this->info("✅ Restored: superadmin@ayaantec.com");

        $this->info('');
        $this->info('✅ All users and roles restored successfully!');
        $this->info('');
        $this->info('Available roles:');
        Role::all()->each(fn($r) => $this->info("  - {$r->name}"));
        $this->info('');
        $this->info('Available users:');
        User::all()->each(fn($u) => $this->info("  - {$u->email} ({$u->name})"));

        return 0;
    }
}

