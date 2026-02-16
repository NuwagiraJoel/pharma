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
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasInvoice;
use App\Support\MultiStoreHelper;
use App\Scopes\StoreScope;

class Sale extends Model
{
    use HasInvoice;
    
    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::addGlobalScope(new StoreScope);
        
        // Auto-set store_id when creating in store context
        static::creating(function ($sale) {
            if (session('current_store_id') && session('store_context') === 'store') {
                $sale->store_id = session('current_store_id');
            }
        });
    }
    
    protected $table = 'sales';

    protected $fillable = [
        'customer_id',
        'store_id', // For multi-store support
        'invoice_no',
        'subtotal',
        'discount_type',
        'discount_value',
        'discount_amount',
        'vat_percent',
        'vat_amount',
        'tax_percent',
        'tax_amount',
        'grand_total',
        'payment_method',
        'currency',

        'status',
        'voided_at',
        'refunded_at',
        'action_note',
        'action_by',
    ];

    protected $casts = [
        'subtotal'        => 'decimal:2',
        'discount_value'  => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'vat_percent'     => 'decimal:2',
        'vat_amount'      => 'decimal:2',
        'tax_percent'     => 'decimal:2',
        'tax_amount'      => 'decimal:2',
        'grand_total'     => 'decimal:2',
        'voided_at'       => 'datetime',
        'refunded_at'     => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class, 'sale_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'sale_id');
    }

    /**
     * Get prescription linked to this sale
     */
    public function prescription()
    {
        return $this->hasOne(\App\Modules\Prescription\Models\Prescription::class, 'sale_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the store that owns this sale
     * Returns null if MultiStore module is not available
     */
    public function store()
    {
        // Check if MultiStore module is available
        if (MultiStoreHelper::available()) {
            return $this->belongsTo(\Modules\MultiStore\Models\Store::class, 'store_id');
        }
        return null;
    }

    /**
     * Get the user who performed the action (void/refund)
     */
    public function actionBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'action_by');
    }

    /**
     * Get invoice type for HasInvoice trait
     */
    protected function getInvoiceType(): string
    {
        return 'sale';
    }

    /**
     * Retrieve the model for route model binding.
     * Bypasses StoreScope for return invoice routes to allow access across stores.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $request = request();
        $uri = $request->getRequestUri();
        $path = $request->path();
        
        // Check if this is a return invoice route by checking the URL
        // Check both URI and path to be safe
        $isReturnRoute = str_contains($uri, 'return/thermal') || 
                        str_contains($uri, 'refund/pdf') ||
                        str_contains($path, 'return/thermal') || 
                        str_contains($path, 'refund/pdf');
        
        if ($isReturnRoute) {
            // For return routes, bypass StoreScope to allow cross-store access
            $model = static::withoutGlobalScopes()->where($field ?? $this->getRouteKeyName(), $value)->first();
            if (!$model) {
                throw (new ModelNotFoundException)->setModel(get_class($this), [$value]);
            }
            return $model;
        }

        // For other routes, use default behavior with scopes
        return parent::resolveRouteBinding($value, $field);
    }

    /**
     * Boot method to auto-sync invoice on save
     */
    protected static function boot()
    {
        parent::boot();

        static::saved(function ($sale) {
            if ($sale->isDirty(['subtotal', 'tax_amount', 'discount_amount', 'grand_total', 'status'])) {
                $sale->syncInvoice();
            }
        });
    }
}
