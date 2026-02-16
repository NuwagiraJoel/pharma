<?php

use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ServiceProvider;

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    */

    'name' => env('APP_NAME', 'Pharmacy Management Software (PMS)'),
    'version' => env('APP_VERSION', '2.0.0'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    */

    'env' => env('APP_ENV', 'production'),
    'installer_force_production' => env('INSTALLER_FORCE_PRODUCTION', false),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    */

    'url' => env('APP_URL', 'http://localhost'),

    'asset_url' => env('ASSET_URL'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    */

    'locale' => env('APP_LOCALE', 'en'),

    /*
    |--------------------------------------------------------------------------
    | Application Fallback Locale
    |--------------------------------------------------------------------------
    */

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    /*
    |--------------------------------------------------------------------------
    | Faker Locale
    |--------------------------------------------------------------------------
    */

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    */

    'key' => env('APP_KEY'),

    'cipher' => 'AES-256-CBC',

    /*
    |--------------------------------------------------------------------------
    | Autoloaded Service Providers
    |--------------------------------------------------------------------------
    | **This section has been fixed and restored.**
    */

    'providers' => ServiceProvider::defaultProviders()->merge([
        /*
         * Package Service Providers (Required by Specification)...
         */
        Spatie\Permission\PermissionServiceProvider::class,
        Maatwebsite\Excel\ExcelServiceProvider::class,
        // Laravel\Horizon\HorizonServiceProvider is removed due to previous dependency conflict.
        Laravel\Telescope\TelescopeServiceProvider::class,

        /*
         * Application Core Service Providers (Mandatory for Laravel Bootup)...
         */
        App\Providers\AppServiceProvider::class,
        App\Providers\AuthServiceProvider::class,       // <-- RESTORED
        App\Providers\EventServiceProvider::class,      // <-- RESTORED
        App\Providers\RouteServiceProvider::class,      // <-- RESTORED
        App\Modules\Pos\Providers\PosServiceProvider::class,
        App\Modules\UserManagement\Providers\UserManagementServiceProvider::class,
        App\Modules\ProductManagement\Providers\ProductManagementServiceProvider::class,
        App\Modules\Purchase\Providers\PurchaseServiceProvider::class,
        App\Modules\Prescription\Providers\PrescriptionServiceProvider::class,
        App\Modules\Reports\Providers\ReportsServiceProvider::class,
        App\Modules\Settings\Providers\SettingsServiceProvider::class,
        App\Modules\Language\Providers\LanguageServiceProvider::class,
        App\Modules\Ecommerce\Providers\EcommerceServiceProvider::class,
        App\Providers\MultiStoreServiceProvider::class,





        /*
         * Modular Monolith Service Providers (Custom Modules)...
         */
        App\Modules\Licensing\Providers\LicensingServiceProvider::class,

    ])->toArray(),

    /*
    |--------------------------------------------------------------------------
    | Class Aliases
    |--------------------------------------------------------------------------
    | [Aliases are omitted for brevity, using defaults]
    */

    'aliases' => Facade::defaultAliases()->merge([
        'Excel' => Maatwebsite\Excel\Facades\Excel::class,
    ])->toArray(),

];
