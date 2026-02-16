<?php

namespace App\Modules\UserManagement\Providers;

use App\Modules\Core\Providers\BaseModuleServiceProvider;

class UserManagementServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Module name (used for config & views)
     */
    protected string $moduleName = 'user-management';

    /**
     * Absolute module path
     */
    protected string $modulePath = __DIR__ . '/..';
}























