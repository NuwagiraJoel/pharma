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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();

            $table->string('key')->unique();
            $table->string('value')->nullable();
            $table->string('group')->nullable()->index();
            $table->string('description')->nullable();

            $table->timestamps();
        });

        // Default pharmacy / POS settings
        DB::table('settings')->insert([
            [
                'key'         => 'expiry_warning_days',
                'value'       => '90',
                'group'       => 'pharmacy',
                'description' => 'Days before expiry to show warning (orange)',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'key'         => 'expiry_danger_days',
                'value'       => '0',
                'group'       => 'pharmacy',
                'description' => 'Expired products blocked after this day (red)',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'key'         => 'currency',
                'value'       => 'USD',
                'group'       => 'pos',
                'description' => 'Default POS currency',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
