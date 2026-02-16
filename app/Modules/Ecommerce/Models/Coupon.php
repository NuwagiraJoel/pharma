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
use App\Modules\ProductManagement\Models\Category;
use Carbon\Carbon;

class Coupon extends Model
{
    protected $table = 'ecommerce_coupons';

    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'value',
        'minimum_purchase',
        'maximum_discount',
        'usage_limit',
        'used_count',
        'per_customer_limit',
        'applicable_to',
        'category_id',
        'product_ids',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'minimum_purchase' => 'decimal:2',
        'maximum_discount' => 'decimal:2',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'per_customer_limit' => 'integer',
        'product_ids' => 'array',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Get the category (if coupon is category-specific)
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get coupon usages
     */
    public function usages()
    {
        return $this->hasMany(CouponUsage::class);
    }

    /**
     * Scope: Active coupons
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function($q) {
                $q->whereNull('start_date')
                  ->orWhere('start_date', '<=', now());
            })
            ->where(function($q) {
                $q->whereNull('end_date')
                  ->orWhere('end_date', '>=', now());
            });
    }

    /**
     * Scope: Available (not expired and within usage limits)
     */
    public function scopeAvailable($query)
    {
        return $query->active()
            ->where(function($q) {
                $q->whereNull('usage_limit')
                  ->orWhereColumn('used_count', '<', 'usage_limit');
            });
    }

    /**
     * Check if coupon is valid
     */
    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->start_date && $this->start_date->isFuture()) {
            return false;
        }

        if ($this->end_date && $this->end_date->isPast()) {
            return false;
        }

        if ($this->usage_limit && $this->used_count >= $this->usage_limit) {
            return false;
        }

        return true;
    }

    /**
     * Check if coupon can be used by customer
     */
    public function canBeUsedBy($customerEmail, $cartTotal = 0, $productIds = []): array
    {
        if (!$this->isValid()) {
            return ['valid' => false, 'message' => 'Coupon is not valid or has expired.'];
        }

        // Check minimum purchase
        if ($this->minimum_purchase && $cartTotal < $this->minimum_purchase) {
            return [
                'valid' => false,
                'message' => "Minimum purchase of {$this->minimum_purchase} required."
            ];
        }

        // Check per customer limit
        if ($this->per_customer_limit) {
            $usageCount = $this->usages()
                ->where('customer_email', $customerEmail)
                ->count();
            
            if ($usageCount >= $this->per_customer_limit) {
                return [
                    'valid' => false,
                    'message' => 'You have reached the maximum usage limit for this coupon.'
                ];
            }
        }

        // Check applicable to
        if ($this->applicable_to === 'category' && $this->category_id) {
            // Check if any product in cart belongs to this category
            if (!empty($productIds)) {
                $cartCategories = \App\Modules\Pos\Models\Product::whereIn('id', $productIds)
                    ->pluck('category_id')
                    ->unique()
                    ->toArray();
                
                if (!in_array($this->category_id, $cartCategories)) {
                    return [
                        'valid' => false,
                        'message' => 'This coupon is not applicable to products in your cart.'
                    ];
                }
            }
        }

        if ($this->applicable_to === 'product' && $this->product_ids) {
            // Check if any product in cart is in the coupon's product list
            if (!empty($productIds)) {
                $hasApplicableProduct = !empty(array_intersect($productIds, $this->product_ids));
                if (!$hasApplicableProduct) {
                    return [
                        'valid' => false,
                        'message' => 'This coupon is not applicable to products in your cart.'
                    ];
                }
            } else {
                return [
                    'valid' => false,
                    'message' => 'This coupon is not applicable to products in your cart.'
                ];
            }
        }

        return ['valid' => true, 'message' => 'Coupon is valid.'];
    }

    /**
     * Calculate discount amount
     */
    public function calculateDiscount($cartTotal): float
    {
        if ($this->type === 'percentage') {
            $discount = ($cartTotal * $this->value) / 100;
            
            // Apply maximum discount if set
            if ($this->maximum_discount && $discount > $this->maximum_discount) {
                $discount = $this->maximum_discount;
            }
            
            return round($discount, 2);
        } else {
            // Fixed amount
            return min($this->value, $cartTotal);
        }
    }

    /**
     * Increment usage count
     */
    public function incrementUsage()
    {
        $this->increment('used_count');
    }
}

