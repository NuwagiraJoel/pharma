<?php

namespace App\Modules\Prescription\Providers;

use App\Modules\Core\Providers\BaseModuleServiceProvider;

class PrescriptionServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Module name (used for config & views)
     */
    protected string $moduleName = 'prescription';

    /**
     * Absolute module path
     */
    protected string $modulePath = __DIR__ . '/..';
}























