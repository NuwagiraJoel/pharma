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
        Schema::create('ecommerce_payment_settings', function (Blueprint $table) {
            $table->id();
            $table->string('gateway'); // ssl_commerz, razorpay, paystack, stripe, cod
            $table->boolean('is_enabled')->default(false);
            $table->string('display_name');
            $table->text('api_key')->nullable();
            $table->text('api_secret')->nullable();
            $table->text('merchant_id')->nullable();
            $table->text('store_id')->nullable();
            $table->text('store_password')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->boolean('is_test_mode')->default(true);
            $table->json('additional_settings')->nullable(); // For gateway-specific settings
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique('gateway');
        });

        // Insert default payment gateways
        \DB::table('ecommerce_payment_settings')->insert([
            [
                'gateway' => 'ssl_commerz',
                'is_enabled' => false,
                'display_name' => 'SSL Commerz',
                'is_test_mode' => true,
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'gateway' => 'razorpay',
                'is_enabled' => false,
                'display_name' => 'Razorpay',
                'is_test_mode' => true,
                'sort_order' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'gateway' => 'paystack',
                'is_enabled' => false,
                'display_name' => 'Paystack',
                'is_test_mode' => true,
                'sort_order' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'gateway' => 'stripe',
                'is_enabled' => false,
                'display_name' => 'Stripe',
                'is_test_mode' => true,
                'sort_order' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'gateway' => 'cod',
                'is_enabled' => true,
                'display_name' => 'Cash on Delivery',
                'is_test_mode' => false,
                'sort_order' => 5,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ecommerce_payment_settings');
    }
};

