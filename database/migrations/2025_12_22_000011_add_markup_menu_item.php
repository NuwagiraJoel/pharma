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
        $inventoryMenu = Menu::where('name', 'Inventory')
            ->whereNull('parent_id')
            ->first();

        if ($inventoryMenu) {
            $maxOrder = Menu::where('parent_id', $inventoryMenu->id)
                ->max('order') ?? 0;

            Menu::create([
                'name' => 'Add Markup',
                'route' => 'admin.markup.index',
                'permission' => 'products.edit',
                'parent_id' => $inventoryMenu->id,
                'order' => $maxOrder + 1,
                'is_active' => true,
            ]);
        }
    }

    public function down(): void
    {
        $inventoryMenu = Menu::where('name', 'Inventory')
            ->whereNull('parent_id')
            ->first();

        if ($inventoryMenu) {
            Menu::where('name', 'Add Markup')
                ->where('parent_id', $inventoryMenu->id)
                ->delete();
        }
    }
};
