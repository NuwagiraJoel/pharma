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
        Schema::table('sales', function (Blueprint $table) {

            if (!Schema::hasColumn('sales', 'status')) {
                $table->enum('status', ['completed', 'voided', 'refunded'])
                    ->default('completed')
                    ->after('payment_method');
            }

            if (!Schema::hasColumn('sales', 'voided_at')) {
                $table->timestamp('voided_at')->nullable()->after('status');
            }

            if (!Schema::hasColumn('sales', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable()->after('voided_at');
            }

            if (!Schema::hasColumn('sales', 'action_note')) {
                $table->text('action_note')->nullable()->after('refunded_at');
            }

            if (!Schema::hasColumn('sales', 'action_by')) {
                $table->foreignId('action_by')
                    ->nullable()
                    ->after('action_note')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'action_by')) $table->dropConstrainedForeignId('action_by');
            if (Schema::hasColumn('sales', 'action_note')) $table->dropColumn('action_note');
            if (Schema::hasColumn('sales', 'refunded_at')) $table->dropColumn('refunded_at');
            if (Schema::hasColumn('sales', 'voided_at')) $table->dropColumn('voided_at');
            if (Schema::hasColumn('sales', 'status')) $table->dropColumn('status');
        });
    }
};
