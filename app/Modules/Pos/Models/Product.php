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
use App\Modules\Pos\Models\ProductBatch;
use Carbon\Carbon;
use App\Models\Setting;
use App\Scopes\StoreScope;


class Product extends Model
{
    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::addGlobalScope(new StoreScope);
        
        // Auto-set store_id when creating in store context
        static::creating(function ($product) {
            if (session('current_store_id') && session('store_context') === 'store') {
                $product->store_id = session('current_store_id');
            }
        });

        // ✅ VALIDATION: Ensure product has at least one batch after creation
        static::created(function ($product) {
            // Check if product has batches (allow some time for batch creation in transaction)
            \DB::afterCommit(function () use ($product) {
                $hasBatches = ProductBatch::where('product_id', $product->id)->exists();
                if (!$hasBatches) {
                    \Log::warning("Product {$product->id} ({$product->name}) was created without any batches. This violates system requirements.");
                    // Don't delete here - let the command handle it
                }
                
                // Auto-sync to Ecommerce: Create EcommerceProduct if Ecommerce module is enabled
                // Only for Main Store products (store_id is null or 1)
                if (($product->store_id === null || $product->store_id == 1) && $product->is_active) {
                    try {
                        if (class_exists(\App\Modules\Ecommerce\Models\EcommerceProduct::class)) {
                            \App\Modules\Ecommerce\Models\EcommerceProduct::firstOrCreate(
                                ['product_id' => $product->id],
                                [
                                    'is_active' => true,
                                    'is_featured' => false,
                                    'sort_order' => 0,
                                ]
                            );
                        }
                    } catch (\Exception $e) {
                        // Silently fail if Ecommerce module is not installed or table doesn't exist
                        \Log::debug("Auto-sync to Ecommerce failed for product {$product->id}: " . $e->getMessage());
                    }
                }
            });
        });
        
        // Auto-sync to Ecommerce on update: Update EcommerceProduct if product becomes active/inactive
        static::updated(function ($product) {
            if ($product->isDirty('is_active') || $product->isDirty('store_id')) {
                \DB::afterCommit(function () use ($product) {
                    try {
                        if (class_exists(\App\Modules\Ecommerce\Models\EcommerceProduct::class)) {
                            $ecommerceProduct = \App\Modules\Ecommerce\Models\EcommerceProduct::where('product_id', $product->id)->first();
                            
                            // Only for Main Store products (store_id is null or 1)
                            if ($product->store_id === null || $product->store_id == 1) {
                                if ($product->is_active) {
                                    // Product is active - ensure EcommerceProduct exists
                                    if (!$ecommerceProduct) {
                                        \App\Modules\Ecommerce\Models\EcommerceProduct::create([
                                            'product_id' => $product->id,
                                            'is_active' => true,
                                            'is_featured' => false,
                                            'sort_order' => 0,
                                        ]);
                                    } else {
                                        // Update existing EcommerceProduct to match product status
                                        $ecommerceProduct->update(['is_active' => true]);
                                    }
                                } else {
                                    // Product is inactive - deactivate EcommerceProduct
                                    if ($ecommerceProduct) {
                                        $ecommerceProduct->update(['is_active' => false]);
                                    }
                                }
                            } else {
                                // Not Main Store product - remove from ecommerce if exists
                                if ($ecommerceProduct) {
                                    $ecommerceProduct->delete();
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        // Silently fail if Ecommerce module is not installed
                        \Log::debug("Auto-sync to Ecommerce failed on update for product {$product->id}: " . $e->getMessage());
                    }
                });
            }
        });
    }

    /**
     * The table associated with the model.
     */
    protected $table = 'products';

    /**
     * Mass assignable attributes.
     */
    protected $fillable = [
        'category_id',
        'vendor_id',
        'store_id', // For multi-store support
        'sku',
        'barcode',
        'name',
        'strength',
        'unit_type',
        'price',
        'purchase_price',
        'markup_percent',
        'stock',
        'low_stock_threshold',
        'image',
        'description',
        'is_active',
    ];

    /**
     * Casts for attributes.
     */
    protected $casts = [
        'price'             => 'decimal:2',
        'purchase_price'    => 'decimal:2',
        'markup_percent'    => 'decimal:2',
        'stock'             => 'integer',
        'low_stock_threshold' => 'integer',
        'is_active'         => 'boolean',
    ];

    /**
     * Scope: Only active products.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /* -------------------------------
 | Relationships
 |-------------------------------*/
    public function batches()
    {
        return $this->hasMany(ProductBatch::class);
    }

    public function category()
    {
        return $this->belongsTo(\App\Modules\ProductManagement\Models\Category::class, 'category_id');
    }

    public function vendor()
    {
        return $this->belongsTo(\App\Modules\Purchase\Models\Vendor::class, 'vendor_id');
    }

    /**
     * Ecommerce product relationship (if Ecommerce module is installed)
     */
    public function ecommerceProduct()
    {
        // Always return the relationship - if module is not installed, 
        // the class won't exist and will throw an error, which is expected behavior
        // The relationship is only used when the Ecommerce module is installed
        return $this->hasOne(\App\Modules\Ecommerce\Models\EcommerceProduct::class, 'product_id');
    }

    /* -------------------------------
 | FEFO: First Expiry First Out
 |-------------------------------*/
    public function availableBatchesFefo()
    {
        $warningDays = (int) Setting::where('key', 'expiry_warning_days')
            ->value('value') ?? 90;

        return $this->hasMany(ProductBatch::class)
            ->where('stock', '>', 0)
            ->whereDate('expiry_date', '>=', now())
            ->orderBy('expiry_date'); // FEFO
    }
}
