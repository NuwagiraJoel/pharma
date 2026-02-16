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
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'product_id',
        'batch_id',
        'quantity',
        'price',
        'total',
        'refunded_quantity',
        'refund_amount',
    ];

    protected $casts = [
        'quantity'          => 'integer',
        'price'             => 'decimal:2',
        'total'             => 'decimal:2',
        'refunded_quantity' => 'integer',
        'refund_amount'     => 'decimal:2',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'batch_id');
    }

    /* -----------------------------
       Helpers
    ------------------------------*/
    public function refundableQty(): int
    {
        return max(0, $this->quantity - $this->refunded_quantity);
    }
}
