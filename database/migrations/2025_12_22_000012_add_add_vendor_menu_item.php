<?php

/**
 * Medicine Care - Pharmacy Management System
 * * This file is part of the Medicine Care PMS project.
 *
 * @package    MedicineCare
 * @author     Masud Hossen <https://codecanyon.net/user/ayaantec>
 * @copyright  2025 Masud Hossen (ayaantec)
 * @license    Envato Market Regular/Extended License
 * @version    2.0.0
 * @link       https://codecanyon.net/user/ayaantec
 */

use Illuminate\Database\Migrations\Migration;
use App\Models\Menu;

return new class extends Migration
{
    public function up(): void
    {
        // Find the Purchase menu (parent)
        $purchaseMenu = Menu::where('name', 'Purchase')
            ->whereNull('parent_id')
            ->first();

        if ($purchaseMenu) {
            // Check if Vendors menu item already exists
            $existingVendor = Menu::where('name', 'Vendors')
                ->where('parent_id', $purchaseMenu->id)
                ->first();

            if (!$existingVendor) {
                // Get the highest order number for children of Purchase
                $maxOrder = Menu::where('parent_id', $purchaseMenu->id)
                    ->max('order') ?? 0;

                // Create Vendors submenu
                Menu::create([
                    'name' => 'Vendors',
                    'route' => 'admin.purchase.vendors.index',
                    'permission' => 'purchase.view',
                    'parent_id' => $purchaseMenu->id,
                    'order' => $maxOrder + 1,
                    'is_active' => true,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Find and delete the Vendors menu item
        $purchaseMenu = Menu::where('name', 'Purchase')
            ->whereNull('parent_id')
            ->first();

        if ($purchaseMenu) {
            Menu::where('name', 'Vendors')
                ->where('parent_id', $purchaseMenu->id)
                ->delete();
        }
    }
};
