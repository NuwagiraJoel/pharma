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
        // First, clean up duplicate doctors (keep the first one, delete others with same license_number)
        $duplicates = DB::table('doctors')
            ->select('license_number', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as count'))
            ->whereNotNull('license_number')
            ->where('license_number', '!=', '')
            ->groupBy('license_number')
            ->having('count', '>', 1)
            ->get();
        
        foreach ($duplicates as $duplicate) {
            // Delete all except the first one (keep_id)
            DB::table('doctors')
                ->where('license_number', $duplicate->license_number)
                ->where('id', '!=', $duplicate->keep_id)
                ->delete();
        }
        
        // Also clean up duplicates by name + phone combination
        $duplicatesByNamePhone = DB::table('doctors')
            ->select('name', 'phone', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as count'))
            ->whereNotNull('name')
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->groupBy('name', 'phone')
            ->having('count', '>', 1)
            ->get();
        
        foreach ($duplicatesByNamePhone as $duplicate) {
            // Delete all except the first one (keep_id)
            DB::table('doctors')
                ->where('name', $duplicate->name)
                ->where('phone', $duplicate->phone)
                ->where('id', '!=', $duplicate->keep_id)
                ->delete();
        }
        
        // Add unique index on license_number (only for non-null values)
        Schema::table('doctors', function (Blueprint $table) {
            // Add unique index on license_number where it's not null
            // MySQL doesn't support partial unique indexes directly, so we'll use a regular unique
            // but allow multiple NULLs (which is MySQL default behavior)
            $table->unique('license_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $table->dropUnique(['license_number']);
        });
    }
};
