<?php

namespace App\Modules\Settings\Providers;

use App\Modules\Core\Providers\BaseModuleServiceProvider;

class SettingsServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Module name (used for config & views)
     */
    protected string $moduleName = 'settings';

    /**
     * Absolute module path
     */
    protected string $modulePath = __DIR__ . '/..';
}























