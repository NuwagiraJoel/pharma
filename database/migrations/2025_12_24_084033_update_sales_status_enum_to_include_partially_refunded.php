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
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // MySQL doesn't support modifying ENUM directly, so we need to alter the column
        DB::statement("ALTER TABLE `sales` MODIFY COLUMN `status` ENUM('completed', 'voided', 'refunded', 'partially_refunded') DEFAULT 'completed'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original enum values
        // First, update any 'partially_refunded' records to 'refunded'
        DB::table('sales')->where('status', 'partially_refunded')->update(['status' => 'refunded']);
        
        // Then alter the column back
        DB::statement("ALTER TABLE `sales` MODIFY COLUMN `status` ENUM('completed', 'voided', 'refunded') DEFAULT 'completed'");
    }
};
