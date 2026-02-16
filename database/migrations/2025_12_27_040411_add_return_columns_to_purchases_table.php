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
        Schema::table('purchases', function (Blueprint $table) {
            // Add return columns if they don't exist
            if (!Schema::hasColumn('purchases', 'returned_at')) {
                $table->timestamp('returned_at')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('purchases', 'return_note')) {
                $table->text('return_note')->nullable()->after('returned_at');
            }
            if (!Schema::hasColumn('purchases', 'returned_by')) {
                $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete()->after('return_note');
            }
            
            // Update payment_status enum to include 'returned'
            // Note: MySQL doesn't support modifying enum directly, so we'll use DB::statement
            if (Schema::hasColumn('purchases', 'payment_status')) {
                \DB::statement("ALTER TABLE `purchases` MODIFY COLUMN `payment_status` ENUM('pending', 'partial', 'paid', 'returned') DEFAULT 'pending'");
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            if (Schema::hasColumn('purchases', 'returned_by')) {
                $table->dropForeign(['returned_by']);
                $table->dropColumn('returned_by');
            }
            if (Schema::hasColumn('purchases', 'return_note')) {
                $table->dropColumn('return_note');
            }
            if (Schema::hasColumn('purchases', 'returned_at')) {
                $table->dropColumn('returned_at');
            }
            
            // Revert payment_status enum (remove 'returned')
            if (Schema::hasColumn('purchases', 'payment_status')) {
                \DB::statement("ALTER TABLE `purchases` MODIFY COLUMN `payment_status` ENUM('pending', 'partial', 'paid') DEFAULT 'pending'");
            }
        });
    }
};
