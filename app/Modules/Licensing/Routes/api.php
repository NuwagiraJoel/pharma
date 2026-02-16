<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Licensing\Http\Controllers\LicenseController;

/*
|--------------------------------------------------------------------------
| Licensing Module - API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('api/license')
    ->name('api.license.')
    ->group(function () {
        Route::get('/health', function () {
            return response()->json([
                'status' => 'ok',
                'app' => config('app.name'),
            ]);
        })->name('health');

        Route::middleware(['web', 'auth'])
            ->group(function () {
                Route::get('/status', [LicenseController::class, 'status'])->name('status');
            });
    });
