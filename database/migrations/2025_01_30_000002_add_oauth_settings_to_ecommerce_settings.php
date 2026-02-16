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
use Illuminate\Support\Facades\DB;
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

        // Add default OAuth settings (disabled by default)
        $baseUrl = config('app.url', 'http://localhost');
        
        DB::table('ecommerce_settings')->insertOrIgnore([
            [
                'key' => 'oauth_google_enabled',
                'value' => '0',
                'group' => 'oauth',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'oauth_google_client_id',
                'value' => '',
                'group' => 'oauth',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'oauth_google_client_secret',
                'value' => '',
                'group' => 'oauth',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'oauth_google_redirect_uri',
                'value' => rtrim($baseUrl, '/') . '/customer/auth/google/callback',
                'group' => 'oauth',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'oauth_facebook_enabled',
                'value' => '0',
                'group' => 'oauth',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'oauth_facebook_client_id',
                'value' => '',
                'group' => 'oauth',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'oauth_facebook_client_secret',
                'value' => '',
                'group' => 'oauth',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'oauth_facebook_redirect_uri',
                'value' => rtrim($baseUrl, '/') . '/customer/auth/facebook/callback',
                'group' => 'oauth',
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
            ->whereIn('key', [
                'oauth_google_enabled', 'oauth_google_client_id', 'oauth_google_client_secret', 'oauth_google_redirect_uri',
                'oauth_facebook_enabled', 'oauth_facebook_client_id', 'oauth_facebook_client_secret', 'oauth_facebook_redirect_uri',
            ])
            ->delete();
    }
};
