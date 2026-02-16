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
        Schema::create('ecommerce_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->default('frontend');
            $table->timestamps();
        });

        // Insert default eCommerce settings
        \DB::table('ecommerce_settings')->insert([
            [
                'key' => 'store_name',
                'value' => 'Pharmacy Care',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'store_tagline',
                'value' => 'Your Trusted Health Partner',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'store_phone',
                'value' => '+00 123-456-789',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'store_email',
                'value' => 'info@pharmacycare.com',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'store_address',
                'value' => '99 New Theme St. XY, USA 12345',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'store_opening_hours',
                'value' => 'Monday – Friday: 9:00-20:00\nSaturday: 11:00 – 15:00',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'free_delivery_threshold',
                'value' => '100',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'newsletter_enabled',
                'value' => '1',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'newsletter_discount',
                'value' => '10',
                'group' => 'frontend',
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
        Schema::dropIfExists('ecommerce_settings');
    }
};

