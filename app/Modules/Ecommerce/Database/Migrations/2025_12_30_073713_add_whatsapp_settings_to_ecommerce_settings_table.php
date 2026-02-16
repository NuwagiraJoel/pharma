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
        if (!Schema::hasTable('ecommerce_settings')) {
            return;
        }

        // Insert WhatsApp settings
        DB::table('ecommerce_settings')->insert([
            [
                'key' => 'whatsapp_enabled',
                'value' => '1',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'whatsapp_number',
                'value' => '',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'whatsapp_message',
                'value' => 'Hello! I have a question about your products.',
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

        DB::table('ecommerce_settings')
            ->whereIn('key', ['whatsapp_enabled', 'whatsapp_number', 'whatsapp_message'])
            ->delete();
    }
};
