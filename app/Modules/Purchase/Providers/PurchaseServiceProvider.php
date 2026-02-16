<?php

namespace App\Modules\Purchase\Providers;

use App\Modules\Core\Providers\BaseModuleServiceProvider;

class PurchaseServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Module name (used for config & views)
     */
    protected string $moduleName = 'purchase';

    /**
     * Absolute module path
     */
    protected string $modulePath = __DIR__ . '/..';
}























