<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Licensing\Http\Controllers\LicenseController;

/*
|--------------------------------------------------------------------------
| Licensing Module - Web Routes (Admin)
|--------------------------------------------------------------------------
*/

Route::middleware(['web', 'auth', 'role:admin|Super Admin'])
    ->prefix('admin/license')
    ->name('admin.license.')
    ->group(function () {

        Route::get('/', [LicenseController::class, 'index'])->name('index');
        Route::post('/verify', [LicenseController::class, 'verify'])->name('verify');
    });
