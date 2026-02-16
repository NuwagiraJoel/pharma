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

return new class extends Migration
{
    public function up(): void
    {
        // Add default VAT, Tax, and Timezone settings if they don't exist
        $settings = [
            [
                'key'         => 'default_vat_percent',
                'value'       => '0',
                'group'       => 'pos',
                'description' => 'Default VAT percentage for invoices',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'key'         => 'default_tax_percent',
                'value'       => '0',
                'group'       => 'pos',
                'description' => 'Default GST/Tax percentage for invoices',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'key'         => 'timezone',
                'value'       => 'UTC',
                'group'       => 'general',
                'description' => 'Application timezone for invoices and reports',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'key'         => 'country',
                'value'       => '',
                'group'       => 'general',
                'description' => 'Country for regional settings',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ];

        foreach ($settings as $setting) {
            DB::table('settings')->updateOrInsert(
                ['key' => $setting['key']],
                $setting
            );
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', [
            'default_vat_percent',
            'default_tax_percent',
            'timezone',
            'country'
        ])->delete();
    }
};




















