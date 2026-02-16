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
    public function up(): void
    {
        Schema::create('cash_store', function (Blueprint $table) {
            $table->id();
            $table->decimal('store_cash', 15, 2)->default(0)->comment('Physical cash in store');
            $table->decimal('bank_balance', 15, 2)->default(0)->comment('Amount in bank account');
            $table->decimal('mfs_balance', 15, 2)->default(0)->comment('Mobile Financial Service balance');
            $table->timestamps();
        });

        // Insert initial record with zero balances
        DB::table('cash_store')->insert([
            'store_cash' => 0,
            'bank_balance' => 0,
            'mfs_balance' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_store');
    }
};
