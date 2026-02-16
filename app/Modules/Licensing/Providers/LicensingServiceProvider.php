<?php

namespace App\Modules\Licensing\Providers;

use App\Modules\Core\Providers\BaseModuleServiceProvider;
use App\Modules\Licensing\Services\LicenseManager;
use App\Modules\Licensing\Services\LicenseServerService;

/**
 * LicensingServiceProvider
 *
 * Handles routing, config, views, migrations via BaseModuleServiceProvider
 */
class LicensingServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Module name (used for config & views)
     */
    protected string $moduleName = 'licensing';

    /**
     * Absolute module path
     */
    protected string $modulePath = __DIR__ . '/..';

    /**
     * Register services.
     */
    public function register(): void
    {
        parent::register();

        // Register EnvatoApiService
        $this->app->singleton(\App\Modules\Licensing\Services\EnvatoApiService::class);
        $this->app->singleton(LicenseServerService::class);

        // Register LicenseManager
        $this->app->singleton(LicenseManager::class, function ($app) {
            return new LicenseManager(
                $app->make(\App\Modules\Licensing\Services\EnvatoApiService::class),
                $app->make(LicenseServerService::class)
            );
        });

        $this->app->alias(LicenseManager::class, 'licensing.service');
    }
}
