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
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->where(function ($query) {
                $query->whereNull('purchase_price')
                    ->orWhere('purchase_price', '<=', 0)
                    ->orWhereNull('price')
                    ->orWhere('price', '<=', 0);
            })
            ->update(['markup_percent' => null]);
    }

    public function down(): void
    {
        // No-op: cannot reliably restore previous markup_percent values.
    }
};
