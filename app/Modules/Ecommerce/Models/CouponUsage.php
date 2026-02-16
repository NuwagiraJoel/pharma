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

class CouponUsage extends Model
{
    protected $table = 'ecommerce_coupon_usages';

    protected $fillable = [
        'coupon_id',
        'order_id',
        'user_id',
        'customer_email',
        'discount_amount',
        'order_total',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
        'order_total' => 'decimal:2',
    ];

    /**
     * Get the coupon
     */
    public function coupon()
    {
        return $this->belongsTo(\App\Modules\Ecommerce\Models\Coupon::class);
    }

    /**
     * Get the order
     */
    public function order()
    {
        return $this->belongsTo(\App\Modules\Ecommerce\Models\Order::class);
    }

    /**
     * Get the user (if registered)
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}

