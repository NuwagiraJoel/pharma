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
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Centralized Invoice Model
 * 
 * This model stores all invoices from different sources:
 * - POS Sales
 * - E-commerce Orders
 * - Purchases
 * - Any future invoice-generating modules
 * 
 * This ensures unified reporting and accounting integration
 */
class Invoice extends Model
{
    protected $fillable = [
        'invoice_no',
        'type',
        'invoiceable_type',
        'invoiceable_id',
        'subtotal',
        'tax_amount',
        'discount_amount',
        'grand_total',
        'currency',
        'status',
        'store_id',
        'metadata',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'metadata' => 'array',
    ];

    /**
     * Get the parent invoiceable model (Sale, Purchase, Order, etc.)
     */
    public function invoiceable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Scope: Filter by type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope: Filter by store
     */
    public function scopeForStore($query, ?int $storeId)
    {
        if ($storeId) {
            return $query->where('store_id', $storeId);
        }
        return $query;
    }

    /**
     * Scope: Filter by status
     */
    public function scopeWithStatus($query, string $status)
    {
        return $query->where('status', $status);
    }
}
