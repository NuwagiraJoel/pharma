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
        Schema::table('sale_items', function (Blueprint $table) {
            if (!Schema::hasColumn('sale_items', 'sale_id')) {
                $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            }

            if (!Schema::hasColumn('sale_items', 'product_id')) {
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            }

            if (!Schema::hasColumn('sale_items', 'price')) {
                $table->decimal('price', 12, 2);
            }

            if (!Schema::hasColumn('sale_items', 'quantity')) {
                $table->integer('quantity');
            }

            if (!Schema::hasColumn('sale_items', 'total')) {
                $table->decimal('total', 12, 2);
            }
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn(['price', 'quantity', 'total']);
            $table->dropForeign(['sale_id']);
            $table->dropForeign(['product_id']);
        });
    }
};
