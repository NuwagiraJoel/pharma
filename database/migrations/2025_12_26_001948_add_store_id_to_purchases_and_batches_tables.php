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
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add store_id to purchases table
        if (Schema::hasTable('purchases') && !Schema::hasColumn('purchases', 'store_id')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->unsignedBigInteger('store_id')->nullable()->after('vendor_id');
                $table->index('store_id');
            });
        }

        // Add store_id to product_batches table
        if (Schema::hasTable('product_batches') && !Schema::hasColumn('product_batches', 'store_id')) {
            Schema::table('product_batches', function (Blueprint $table) {
                $table->unsignedBigInteger('store_id')->nullable()->after('product_id');
                $table->index('store_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('purchases') && Schema::hasColumn('purchases', 'store_id')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->dropIndex(['store_id']);
                $table->dropColumn('store_id');
            });
        }

        if (Schema::hasTable('product_batches') && Schema::hasColumn('product_batches', 'store_id')) {
            Schema::table('product_batches', function (Blueprint $table) {
                $table->dropIndex(['store_id']);
                $table->dropColumn('store_id');
            });
        }
    }
};
