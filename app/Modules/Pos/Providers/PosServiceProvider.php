<?php

namespace App\Modules\Pos\Providers;

use App\Modules\Core\Providers\BaseModuleServiceProvider;

class PosServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Module name (used for config & views)
     */
    protected string $moduleName = 'pos';

    /**
     * Absolute module path
     */
    protected string $modulePath = __DIR__ . '/..';
}
