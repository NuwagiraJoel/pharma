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
use App\Scopes\StoreScope;

class Payment extends Model
{
    protected $table = 'payments';

    protected $fillable = [
        'store_id',
        'sale_id',
        'method',
        'amount',
        'reference',
        'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();
        
        // Apply StoreScope to filter by store_id
        static::addGlobalScope(new StoreScope);
        
        // Auto-set store_id when creating in store context
        static::creating(function ($payment) {
            if (session('current_store_id') && session('store_context') === 'store') {
                $payment->store_id = session('current_store_id');
            } elseif ($payment->sale_id) {
                // Get store_id from related sale if available
                $sale = Sale::find($payment->sale_id);
                if ($sale && $sale->store_id) {
                    $payment->store_id = $sale->store_id;
                }
            }
        });
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
