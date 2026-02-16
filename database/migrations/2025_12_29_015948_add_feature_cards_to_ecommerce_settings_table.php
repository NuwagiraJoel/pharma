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
        if (!Schema::hasTable('ecommerce_settings')) {
            return;
        }

        // Add feature cards settings
        \DB::table('ecommerce_settings')->insertOrIgnore([
            // Feature Card 1: Free Delivery
            [
                'key' => 'feature_1_title',
                'value' => 'Free delivery over {{amount}}',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'feature_1_description',
                'value' => 'Get free shipping on orders above {{amount}}',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'feature_1_icon',
                'value' => 'fas fa-truck',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'feature_1_bg_color',
                'value' => 'bg-green-100',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'feature_1_enabled',
                'value' => '1',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            
            // Feature Card 2: Easy Return
            [
                'key' => 'feature_2_title',
                'value' => 'Easy return policy',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'feature_2_description',
                'value' => '30-day return guarantee on all products',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'feature_2_icon',
                'value' => 'fas fa-undo',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'feature_2_bg_color',
                'value' => 'bg-blue-100',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'feature_2_enabled',
                'value' => '1',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            
            // Feature Card 3: Money Back
            [
                'key' => 'feature_3_title',
                'value' => '100% Money back',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'feature_3_description',
                'value' => 'Satisfaction guaranteed or your money back',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'feature_3_icon',
                'value' => 'fas fa-money-bill-wave',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'feature_3_bg_color',
                'value' => 'bg-yellow-100',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'feature_3_enabled',
                'value' => '1',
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
        if (!Schema::hasTable('ecommerce_settings')) {
            return;
        }

        \DB::table('ecommerce_settings')->whereIn('key', [
            'feature_1_title', 'feature_1_description', 'feature_1_icon', 'feature_1_bg_color', 'feature_1_enabled',
            'feature_2_title', 'feature_2_description', 'feature_2_icon', 'feature_2_bg_color', 'feature_2_enabled',
            'feature_3_title', 'feature_3_description', 'feature_3_icon', 'feature_3_bg_color', 'feature_3_enabled',
        ])->delete();
    }
};
