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
        // Add 'bkash' and 'paytm' to payment_method enum
        // MySQL doesn't support modifying enum directly, so we use DB::statement
        DB::statement("ALTER TABLE `ecommerce_orders` MODIFY COLUMN `payment_method` ENUM('ssl_commerz', 'razorpay', 'paystack', 'stripe', 'cod', 'bkash', 'paytm') DEFAULT 'cod'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'bkash' and 'paytm' from payment_method enum
        DB::statement("ALTER TABLE `ecommerce_orders` MODIFY COLUMN `payment_method` ENUM('ssl_commerz', 'razorpay', 'paystack', 'stripe', 'cod') DEFAULT 'cod'");
    }
};

