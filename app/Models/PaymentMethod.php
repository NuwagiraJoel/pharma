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

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $fillable = [
        'name',
        'type',
        'account_details',
        'status',
        'order',
    ];

    protected $casts = [
        'status' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * Get active payment methods ordered by order
     */
    public function scopeActive($query)
    {
        return $query->where('status', true)->orderBy('order');
    }

    /**
     * Get payment methods by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type)->active();
    }

    /**
     * Map payment method type to cash store method
     */
    public function getCashStoreMethodAttribute()
    {
        return match($this->type) {
            'Cash' => 'store_cash',
            'Bank', 'Card' => 'bank',
            'MFS' => 'mfs',
            default => 'store_cash',
        };
    }
}
