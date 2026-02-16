<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\MultiStoreHelper;

/**
 * Centralized Settings Service
 * 
 * All stores pull their configuration from the Default/Main PMS store.
 * This ensures consistency across all branches while allowing individual
 * stores to have their own address/phone for invoices.
 */
class CentralizedSettingsService
{
    /**
     * Get a setting value from the default store
     * Falls back to regular settings if not in store context
     * 
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        // If in store context, always pull from default store settings
        if (session('store_context') === 'store' && session('current_store_id')) {
            // Check if MultiStore module is available and stores table exists
            if (static::hasMultiStoreStoreModel() && \Illuminate\Support\Facades\Schema::hasTable('stores')) {
                try {
                    // Get default store settings (master template)
                    $defaultStore = \Modules\MultiStore\Models\Store::getDefault();
                    if ($defaultStore) {
                        // Settings are global, not store-specific in the database
                        // But we ensure we're using the "master" settings
                        return Setting::get($key, $default);
                    }
                } catch (\Exception $e) {
                    // If error, fallback to regular settings
                    \Log::debug('Error getting default store: ' . $e->getMessage());
                }
            }
        }
        
        // Regular settings retrieval (for main PMS/default store)
        return Setting::get($key, $default);
    }

    /**
     * Get company logo from default store (Global Logo)
     * 
     * @return string|null
     */
    public static function getGlobalLogo()
    {
        return static::get('company_logo');
    }

    /**
     * Get currency from default store
     * 
     * @return string
     */
    public static function getCurrency()
    {
        return static::get('currency', 'USD');
    }

    /**
     * Get timezone from default store
     * 
     * @return string
     */
    public static function getTimezone()
    {
        return static::get('timezone', config('app.timezone', 'UTC'));
    }

    /**
     * Get default VAT percent from default store
     * 
     * @return float
     */
    public static function getDefaultVAT()
    {
        return (float) static::get('default_vat_percent', 0);
    }

    /**
     * Get default GST/Tax percent from default store
     * 
     * @return float
     */
    public static function getDefaultGST()
    {
        return (float) static::get('default_tax_percent', 0);
    }

    /**
     * Get company name from default store
     * 
     * @return string
     */
    public static function getCompanyName()
    {
        $name = static::get('company_name');
        // If not set, try to get from ecommerce settings as fallback
        if (!$name || $name === config('app.name')) {
            if (class_exists(\App\Modules\Ecommerce\Models\EcommerceSetting::class)) {
                $ecommerceName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name');
                if ($ecommerceName && $ecommerceName !== 'Pharmacy Care') {
                    return $ecommerceName;
                }
            }
        }
        // Final fallback
        return $name ?: 'Pharmacy Care';
    }

    /**
     * Get store-specific address and phone for invoices
     * These come from the individual store's record, not settings
     * 
     * @return array ['address' => string|null, 'phone' => string|null]
     */
    public static function getStoreContactInfo()
    {
        // Check if MultiStore module is available and stores table exists
        if (!static::hasMultiStoreStoreModel()) {
            return [
                'address' => static::get('company_address'),
                'phone' => static::get('company_phone'),
                'email' => static::get('company_email'),
            ];
        }
        
        // Check if stores table exists
        if (!\Illuminate\Support\Facades\Schema::hasTable('stores')) {
            return [
                'address' => static::get('company_address'),
                'phone' => static::get('company_phone'),
                'email' => static::get('company_email'),
            ];
        }
        
        try {
            if (session('store_context') === 'store' && session('current_store_id')) {
                $store = \Modules\MultiStore\Models\Store::find(session('current_store_id'));
                if ($store) {
                    return [
                        'address' => $store->address,
                        'phone' => $store->phone,
                        'email' => $store->email,
                    ];
                }
            }
            
            // Fallback to default store or settings
            $defaultStore = \Modules\MultiStore\Models\Store::getDefault();
            if ($defaultStore) {
                return [
                    'address' => $defaultStore->address ?? static::get('company_address'),
                    'phone' => $defaultStore->phone ?? static::get('company_phone'),
                    'email' => $defaultStore->email ?? static::get('company_email'),
                ];
            }
        } catch (\Exception $e) {
            // If any error occurs, fallback to settings
            \Log::debug('Error getting store contact info: ' . $e->getMessage());
        }
        
        return [
            'address' => static::get('company_address'),
            'phone' => static::get('company_phone'),
            'email' => static::get('company_email'),
        ];
    }

    private static function hasMultiStoreStoreModel(): bool
    {
        $storePath = base_path('Modules/MultiStore/Models/Store.php');
        if (!is_file($storePath)) {
            return false;
        }

        return MultiStoreHelper::available();
    }
}
