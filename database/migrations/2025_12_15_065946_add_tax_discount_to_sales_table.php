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

return new class extends Migration
{
    public function up(): void
    {
        // This migration is redundant - sales table already has tax_amount and discount_amount
        // Skip if columns already exist or if using the new structure
        if (!Schema::hasColumn('sales', 'tax') && !Schema::hasColumn('sales', 'tax_amount')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->decimal('tax', 12, 2)->default(0)->after('grand_total');
            });
        }
        if (!Schema::hasColumn('sales', 'discount') && !Schema::hasColumn('sales', 'discount_amount')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->decimal('discount', 12, 2)->default(0)->after('grand_total');
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropColumn(['tax', 'discount']);
            });
        }
    }
};
