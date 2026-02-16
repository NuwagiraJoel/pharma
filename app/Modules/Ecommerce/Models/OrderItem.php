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

class OrderItem extends Model
{
    protected $table = 'ecommerce_order_items';

    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'product_sku',
        'price',
        'quantity',
        'subtotal',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
        'subtotal' => 'decimal:2',
    ];

    /**
     * Get the order
     */
    public function order()
    {
        return $this->belongsTo(\App\Modules\Ecommerce\Models\Order::class, 'order_id');
    }

    /**
     * Get the product (Main Store only)
     */
    public function product()
    {
        return $this->belongsTo(\App\Modules\Pos\Models\Product::class, 'product_id')
            ->where(function($query) {
                // Main Store: store_id is null or 1
                $query->whereNull('store_id')
                      ->orWhere('store_id', 1);
            });
    }
}

