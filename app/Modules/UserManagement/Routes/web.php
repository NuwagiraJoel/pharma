<?php

use Illuminate\Support\Facades\Route;
use App\Modules\UserManagement\Http\Controllers\UserController;
use App\Modules\UserManagement\Http\Controllers\RoleController;

Route::middleware(['web', 'auth'])
    ->prefix('admin/users')
    ->name('admin.users.')
    ->group(function () {

        // Users
        Route::get('/', [UserController::class, 'index'])
            ->name('index')
            ->middleware('permission:users.view');

        Route::get('create', [UserController::class, 'create'])
            ->name('create')
            ->middleware('permission:users.create');

        Route::post('/', [UserController::class, 'store'])
            ->name('store')
            ->middleware('permission:users.create');

        Route::get('{user}/edit', [UserController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:users.edit');

        Route::put('{user}', [UserController::class, 'update'])
            ->name('update')
            ->middleware('permission:users.edit');

        Route::delete('{user}', [UserController::class, 'destroy'])
            ->name('destroy')
            ->middleware('permission:users.delete');

        // Roles & Permissions
        Route::prefix('roles')
            ->name('roles.')
            ->group(function () {
                Route::get('/', [RoleController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:roles.view');

                Route::get('create', [RoleController::class, 'create'])
                    ->name('create')
                    ->middleware('permission:roles.create');

                Route::post('/', [RoleController::class, 'store'])
                    ->name('store')
                    ->middleware('permission:roles.create');

                Route::get('{role}/edit', [RoleController::class, 'edit'])
                    ->name('edit')
                    ->middleware('permission:roles.edit');

                Route::put('{role}', [RoleController::class, 'update'])
                    ->name('update')
                    ->middleware('permission:roles.edit');

                Route::delete('{role}', [RoleController::class, 'destroy'])
                    ->name('destroy')
                    ->middleware('permission:roles.delete');
            });
    });























