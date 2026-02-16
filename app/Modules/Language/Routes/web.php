<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Language\Http\Controllers\LanguageController;

Route::middleware(['web', 'auth'])
    ->prefix('admin/language')
    ->name('admin.language.')
    ->group(function () {
        Route::get('/', [LanguageController::class, 'index'])->name('index')->middleware('permission:settings.view');
        Route::post('/set', [LanguageController::class, 'setLanguage'])->name('set')->middleware('permission:settings.view');
    });






















