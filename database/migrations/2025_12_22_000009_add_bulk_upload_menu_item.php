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
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Menu;

return new class extends Migration
{
    public function up(): void
    {
        // Find the Inventory menu (parent)
        $inventoryMenu = Menu::where('name', 'Inventory')
            ->whereNull('parent_id')
            ->first();

        if ($inventoryMenu) {
            // Get the highest order number for children of Inventory
            $maxOrder = Menu::where('parent_id', $inventoryMenu->id)
                ->max('order') ?? 0;

            // Create Bulk Upload submenu
            Menu::create([
                'name' => 'Bulk Upload',
                'route' => 'admin.products.bulk-upload',
                'permission' => 'products.create',
                'parent_id' => $inventoryMenu->id,
                'order' => $maxOrder + 1,
                'is_active' => true,
            ]);
        }
    }

    public function down(): void
    {
        // Find and delete the Bulk Upload menu item
        $inventoryMenu = Menu::where('name', 'Inventory')
            ->whereNull('parent_id')
            ->first();

        if ($inventoryMenu) {
            Menu::where('name', 'Bulk Upload')
                ->where('parent_id', $inventoryMenu->id)
                ->delete();
        }
    }
};
