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
        if (!Schema::hasTable('ecommerce_banners')) {
            return;
        }

        Schema::table('ecommerce_banners', function (Blueprint $table) {
            $table->string('image_path_desktop')->nullable()->after('image_path');
            $table->string('image_path_tablet')->nullable()->after('image_path_desktop');
            $table->string('image_path_mobile')->nullable()->after('image_path_tablet');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('ecommerce_banners')) {
            return;
        }

        Schema::table('ecommerce_banners', function (Blueprint $table) {
            $table->dropColumn(['image_path_desktop', 'image_path_tablet', 'image_path_mobile']);
        });
    }
};
