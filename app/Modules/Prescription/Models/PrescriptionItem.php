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

namespace App\Modules\Prescription\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Pos\Models\Product;

class PrescriptionItem extends Model
{
    protected $fillable = [
        'prescription_id',
        'product_id',
        'strength',
        'dosage',
        'time_of_day',
        'meal_relation',
        'instructions',
        'duration_days',
        'total_quantity',
        'sort_order',
    ];

    protected $casts = [
        'time_of_day' => 'array',
    ];

    /**
     * Get prescription for this item
     */
    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    /**
     * Get product for this item
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Generate instruction string (Sig) from UMS fields
     */
    public function generateInstructions(): string
    {
        $parts = [];

        // Dosage
        if ($this->dosage) {
            $parts[] = $this->dosage;
        }

        // Time of day
        if ($this->time_of_day && is_array($this->time_of_day) && count($this->time_of_day) > 0) {
            $timeLabels = [];
            foreach ($this->time_of_day as $time) {
                $timeLabels[] = ucfirst($time);
            }
            $parts[] = implode(' & ', $timeLabels);
        }

        // Meal relation
        if ($this->meal_relation) {
            $mealLabels = [
                'before_meal' => 'Before Meal',
                'after_meal' => 'After Meal',
                'with_food' => 'With Food',
                'empty_stomach' => 'Empty Stomach',
            ];
            $parts[] = $mealLabels[$this->meal_relation] ?? ucfirst(str_replace('_', ' ', $this->meal_relation));
        }

        return implode(' - ', $parts);
    }
}

