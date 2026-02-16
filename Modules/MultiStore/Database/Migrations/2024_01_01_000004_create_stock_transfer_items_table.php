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
        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->constrained('stock_transfers')->onDelete('cascade');
            
            // Use unsignedBigInteger if products table doesn't exist yet (for testing)
            if (Schema::hasTable('products')) {
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            } else {
                $table->unsignedBigInteger('product_id');
            }
            
            $table->integer('quantity_requested')->default(0);
            $table->integer('quantity_sent')->default(0);
            $table->integer('quantity_received')->default(0);
            $table->decimal('unit_cost', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        
        // Add foreign key constraint if products table exists
        if (Schema::hasTable('products')) {
            Schema::table('stock_transfer_items', function (Blueprint $table) {
                $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
    }
};

