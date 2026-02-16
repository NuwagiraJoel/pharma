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
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;
use App\Traits\HasInvoice;
use App\Scopes\StoreScope;

class Purchase extends Model
{
    use HasInvoice;
    
    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::addGlobalScope(new StoreScope);
        
        // Auto-set store_id when creating in store context
        static::creating(function ($purchase) {
            if (session('current_store_id') && session('store_context') === 'store') {
                $purchase->store_id = session('current_store_id');
            }
        });
    }
    
    protected $table = 'purchases';

    protected $fillable = [
        'vendor_id',
        'store_id', // For multi-store support
        'invoice_no',
        'purchase_date',
        'due_date',
        'subtotal',
        'tax_percent',
        'tax_amount',
        'discount_amount',
        'grand_total',
        'paid_amount',
        'payment_status',
        'payment_method',
        'store_payment_method',
        'notes',
        'created_by',
        'returned_at',
        'return_note',
        'returned_by',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_percent' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'returned_at' => 'datetime',
    ];

    /**
     * Get the vendor for this purchase
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * Get the user who created this purchase
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the items for this purchase
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    /**
     * Get the user who returned this purchase
     */
    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    /**
     * Get invoice type for HasInvoice trait
     */
    protected function getInvoiceType(): string
    {
        return 'purchase';
    }

    /**
     * Boot method to auto-sync invoice on save
     */
    protected static function boot()
    {
        parent::boot();

        static::saved(function ($purchase) {
            if ($purchase->isDirty(['subtotal', 'tax_amount', 'discount_amount', 'grand_total', 'payment_status'])) {
                $purchase->syncInvoice([
                    'status' => $purchase->payment_status === 'paid' ? 'completed' : 'pending',
                ]);
            }
        });
    }
}


