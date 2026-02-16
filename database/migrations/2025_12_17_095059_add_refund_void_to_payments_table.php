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

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // First, add base columns if they don't exist
            if (!Schema::hasColumn('payments', 'sale_id')) {
                $table->foreignId('sale_id')->nullable()->after('id');
            }
            if (!Schema::hasColumn('payments', 'method')) {
                $table->string('method')->default('cash')->after('sale_id');
            }
            if (!Schema::hasColumn('payments', 'amount')) {
                $table->decimal('amount', 12, 2)->default(0)->after('method');
            }
            if (!Schema::hasColumn('payments', 'reference')) {
                $table->string('reference')->nullable()->after('amount');
            }

            // Then add status and audit columns
            if (!Schema::hasColumn('payments', 'status')) {
                $table->string('status')->default('paid')->after('reference');
            }

            if (!Schema::hasColumn('payments', 'voided_at')) {
                $table->timestamp('voided_at')->nullable()->after('status');
            }

            if (!Schema::hasColumn('payments', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable()->after('voided_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'refunded_at')) $table->dropColumn('refunded_at');
            if (Schema::hasColumn('payments', 'voided_at')) $table->dropColumn('voided_at');
            if (Schema::hasColumn('payments', 'status')) $table->dropColumn('status');
        });
    }
};
