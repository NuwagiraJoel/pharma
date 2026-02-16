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

namespace App\Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;

class EcommerceProduct extends Model
{
    protected $table = 'ecommerce_products';

    protected $fillable = [
        'product_id',
        'image',
        'description',
        'is_featured',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get the main product
     */
    public function product()
    {
        return $this->belongsTo(\App\Modules\Pos\Models\Product::class, 'product_id');
    }

    /**
     * Scope: Only active ecommerce products
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Featured products
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope: Products with Main Store products only
     */
    public function scopeMainStore($query)
    {
        return $query->whereHas('product', function($q) {
            $q->whereNull('store_id')
              ->orWhere('store_id', 1);
        });
    }
}

