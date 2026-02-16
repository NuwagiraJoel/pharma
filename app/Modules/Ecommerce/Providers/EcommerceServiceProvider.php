<?php

namespace App\Modules\Ecommerce\Providers;

use App\Modules\Core\Providers\BaseModuleServiceProvider;

class EcommerceServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Module name (used for config & views)
     */
    protected string $moduleName = 'ecommerce';

    /**
     * Absolute module path
     */
    protected string $modulePath = __DIR__ . '/..';
}
