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
        if (Schema::hasTable('invoices')) {
            Schema::dropIfExists('invoices');
        }
        
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no')->unique();
            $table->string('type'); // 'sale', 'purchase', 'order', etc.
            
            // Polymorphic relationship to source model (Sale, Purchase, Order, etc.)
            $table->morphs('invoiceable');
            
            // Financial data
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            
            // Status and store
            $table->string('status')->default('completed'); // completed, pending, cancelled, refunded
            $table->unsignedBigInteger('store_id')->nullable();
            
            // Metadata
            $table->json('metadata')->nullable(); // Store additional data
            
            $table->timestamps();
            
            // Indexes
            $table->index('invoice_no');
            $table->index('type');
            $table->index('store_id');
            $table->index('status');
            // Note: morphs() already creates index on invoiceable_type and invoiceable_id
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
