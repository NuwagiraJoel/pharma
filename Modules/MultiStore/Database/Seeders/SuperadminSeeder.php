<?php

namespace Modules\MultiStore\Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SuperadminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Creates the Multi-Store Superadmin user automatically.
     * This user has access to the Super Admin Control Hub.
     */
    public function run(): void
    {
        // Get or create Super Admin role
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin']);
        
        // Create Multi-Store superadmin user
        $superadmin = User::firstOrCreate(
            ['email' => 'superadmin@ayaantec.com'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('Superadmin_ayaantec'),
                'email_verified_at' => now(),
            ]
        );
        
        // Assign Super Admin role
        if (!$superadmin->hasRole('Super Admin')) {
            $superadmin->assignRole('Super Admin');
        }
        
        // Also assign admin role for backward compatibility
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        if (!$superadmin->hasRole('admin')) {
            $superadmin->assignRole('admin');
        }
        
        $this->command->info('✅ Multi-Store Superadmin user created: superadmin@ayaantec.com / Superadmin_ayaantec');
    }
}

