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

namespace App\Modules\Purchase\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Pos\Models\Product;
use App\Modules\Pos\Models\ProductBatch;

class PurchaseItem extends Model
{
    protected $fillable = [
        'purchase_id',
        'product_id',
        'batch_no',
        'expiry_date',
        'purchase_price',
        'quantity',
        'total',
        'batch_id',
        'returned_quantity',
        'return_amount',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'purchase_price' => 'decimal:2',
        'quantity' => 'integer',
        'total' => 'decimal:2',
        'returned_quantity' => 'integer',
        'return_amount' => 'decimal:2',
    ];

    /**
     * Get purchase for this item
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /**
     * Get product for this item
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get batch created for this item
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'batch_id');
    }

    /* -----------------------------
       Helpers
    ------------------------------*/
    public function returnableQty(): int
    {
        return max(0, $this->quantity - ($this->returned_quantity ?? 0));
    }
}














