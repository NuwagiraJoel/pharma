<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Settings\Http\Controllers\SettingsController;
use App\Modules\Settings\Http\Controllers\EmailSettingsController;

Route::middleware(['web', 'auth'])
    ->prefix('admin/settings')
    ->name('admin.settings.')
    ->group(function () {

        Route::get('/', [SettingsController::class, 'index'])
            ->name('index')
            ->middleware('permission:settings.view');

        Route::post('/', [SettingsController::class, 'update'])
            ->name('update')
            ->middleware('permission:settings.manage');

        // Theme toggle (AJAX)
        Route::post('theme', [SettingsController::class, 'toggleTheme'])
            ->name('theme.toggle');

        // Email Settings
        Route::prefix('email')
            ->name('email.')
            ->middleware('permission:settings.manage')
            ->group(function () {
                Route::get('/', [EmailSettingsController::class, 'index'])
                    ->name('index');
                
                Route::put('/', [EmailSettingsController::class, 'update'])
                    ->name('update');
                
                Route::post('test', [EmailSettingsController::class, 'test'])
                    ->name('test');
            });
    });















