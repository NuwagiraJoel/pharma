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
    public function up(): void
    {
        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained('prescriptions')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            
            // Medicine details
            $table->string('strength')->nullable();
            $table->string('dosage')->nullable(); // e.g., "1 Tablet", "2 Capsules"
            
            // UMS (Universal Medication Schedule) fields
            $table->json('time_of_day')->nullable(); // Array: ['morning', 'afternoon', 'evening', 'night']
            $table->enum('meal_relation', ['before_meal', 'after_meal', 'with_food', 'empty_stomach'])->nullable();
            
            // Instructions (Sig) - auto-generated or manual
            $table->text('instructions')->nullable();
            
            // Duration and quantity
            $table->integer('duration_days')->nullable(); // e.g., 7 days
            $table->integer('total_quantity')->nullable(); // Auto-calculated or manual
            
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('prescription_id');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_items');
    }
};

