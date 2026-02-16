<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class FixAdminUser extends Command
{
    protected $signature = 'admin:fix {email?} {password?}';
    protected $description = 'Create or reset admin user credentials';

    public function handle()
    {
        $email = $this->argument('email') ?? 'admin@pms.com';
        $password = $this->argument('password') ?? 'admin';

        // Get or create Super Admin role
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin']);
        $adminRole = Role::firstOrCreate(['name' => 'admin']);

        // Create or update admin user
        $admin = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'System Administrator',
                'password' => Hash::make($password),
            ]
        );

        // Assign roles
        if (!$admin->hasRole('Super Admin')) {
            $admin->assignRole('Super Admin');
        }
        if (!$admin->hasRole('admin')) {
            $admin->assignRole('admin');
        }

        $this->info("✅ Admin user fixed successfully!");
        $this->info("Email: {$email}");
        $this->info("Password: {$password}");
        $this->info("");
        $this->info("You can now login with these credentials.");

        return 0;
    }
}

