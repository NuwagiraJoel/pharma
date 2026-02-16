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

class PaymentSetting extends Model
{
    protected $table = 'ecommerce_payment_settings';

    protected $fillable = [
        'gateway',
        'is_enabled',
        'display_name',
        'api_key',
        'api_secret',
        'merchant_id',
        'store_id',
        'store_password',
        'webhook_secret',
        'is_test_mode',
        'additional_settings',
        'sort_order',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'is_test_mode' => 'boolean',
        'additional_settings' => 'array',
        'sort_order' => 'integer',
    ];

    /**
     * Scope: Enabled gateways
     */
    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true)->orderBy('sort_order');
    }

    /**
     * Get gateway by name
     */
    public static function getGateway($gateway)
    {
        return static::where('gateway', $gateway)->first();
    }
}

