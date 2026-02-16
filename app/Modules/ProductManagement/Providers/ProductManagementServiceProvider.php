<?php

namespace App\Modules\ProductManagement\Providers;

use App\Modules\Core\Providers\BaseModuleServiceProvider;

class ProductManagementServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Module name (used for config & views)
     */
    protected string $moduleName = 'product-management';

    /**
     * Absolute module path
     */
    protected string $modulePath = __DIR__ . '/..';
}























