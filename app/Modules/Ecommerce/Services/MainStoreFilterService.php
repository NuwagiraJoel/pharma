<?php

namespace App\Modules\Ecommerce\Services;

/**
 * Service to ensure all eCommerce queries filter for Main Store only
 * Main Store: store_id is null or 1
 */
class MainStoreFilterService
{
    /**
     * Apply Main Store filter to a query
     */
    public static function applyMainStoreFilter($query)
    {
        return $query->where(function($q) {
            $q->whereNull('store_id')
              ->orWhere('store_id', 1);
        });
    }

    /**
     * Check if a product belongs to Main Store
     */
    public static function isMainStoreProduct($product)
    {
        return is_null($product->store_id) || $product->store_id == 1;
    }

    /**
     * Get Main Store ID (null or 1)
     */
    public static function getMainStoreId()
    {
        // Main Store can be identified as null or 1
        // We'll use null as the primary identifier
        return null;
    }
}

