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

namespace App\Modules\Pos\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'date_of_birth',
        'gender',
        'notes',
        'is_active',
        'due_amount',
        'store_id',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'is_active' => 'boolean',
        'due_amount' => 'decimal:2',
    ];

    public function sales()
    {
        return $this->hasMany(Sale::class, 'customer_id');
    }

    public function payments()
    {
        return $this->hasMany(\App\Modules\Pos\Models\CustomerPayment::class);
    }

    public function getTotalDueAttribute()
    {
        return $this->due_amount ?? 0;
    }
}











