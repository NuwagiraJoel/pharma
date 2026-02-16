<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create Permissions
        $permissions = [
            // POS Permissions
            'pos.access',
            'pos.refund',
            'pos.void',
            'pos.view',

            // Purchase Permissions
            'purchase.create',
            'purchase.edit',
            'purchase.delete',
            'purchase.view',

            // Inventory Permissions
            'inventory.manage',
            'inventory.view',
            'inventory.edit',
            'view-inventory', // For Pharmacist role

            // Sales Permissions
            'create-sale',
            'edit-sale',
            'view-sale',
            'delete-sale',

            // Product Permissions
            'products.create',
            'products.edit',
            'products.delete',
            'products.view',

            // User Management Permissions
            'users.create',
            'users.edit',
            'users.delete',
            'users.view',

            // Role & Permission Permissions
            'roles.create',
            'roles.edit',
            'roles.delete',
            'roles.view',

            // Reports Permissions
            'reports.view',
            'reports.export',

            // Settings Permissions
            'settings.manage',
            'settings.view',
            'manage-settings', // For sidebar check

            // Prescription Permissions
            'prescriptions.create',
            'prescriptions.edit',
            'prescriptions.delete',
            'prescriptions.view',

            // Doctor Permissions
            'doctors.create',
            'doctors.edit',
            'doctors.delete',
            'doctors.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create Roles
        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);
        $pharmacist = Role::firstOrCreate(['name' => 'Pharmacist']);
        $doctor = Role::firstOrCreate(['name' => 'Doctor']);
        
        // Keep existing roles for backward compatibility
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $manager = Role::firstOrCreate(['name' => 'manager']);
        $cashier = Role::firstOrCreate(['name' => 'cashier']);
        $accountant = Role::firstOrCreate(['name' => 'accountant']);

        // Assign ALL permissions to Super Admin
        $superAdmin->givePermissionTo(Permission::all());

        // Assign limited permissions to Pharmacist
        $pharmacist->givePermissionTo([
            'view-inventory',
            'create-sale',
            'view-sale',
            'products.view',
            'prescriptions.view',
        ]);

        // Assign all permissions to admin (for backward compatibility)
        $admin->givePermissionTo(Permission::all());

        // Assign permissions to manager
        $manager->givePermissionTo([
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

        // Assign permissions to cashier
        $cashier->givePermissionTo([
            'pos.access',
            'pos.view',
            'products.view',
            'prescriptions.view',
        ]);

        // Assign permissions to accountant
        $accountant->givePermissionTo([
            'purchase.view',
            'reports.view',
            'reports.export',
            'products.view',
        ]);

        // Assign permissions to Doctor
        $doctor->givePermissionTo([
            'prescriptions.create',
            'prescriptions.edit',
            'prescriptions.view',
            'doctors.view',
        ]);

        // Create default admin user if doesn't exist
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@pms.com'],
            [
                'name' => 'System Administrator',
                'password' => bcrypt('admin'),
                'email_verified_at' => now(),
            ]
        );

        // Assign Super Admin role to default admin user
        if (!$adminUser->hasRole('Super Admin')) {
            $adminUser->assignRole('Super Admin');
        }

        $this->command->info('Roles and permissions seeded successfully!');
        $this->command->info('Default admin user: admin@pms.com / admin');
        $this->command->info('Super Admin role created with all permissions.');
        $this->command->info('Pharmacist role created with limited permissions (view-inventory, create-sale, view-sale).');
        $this->command->info('Doctor role created with prescription and doctor view permissions.');
    }
}















