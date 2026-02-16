<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Prescription\Http\Controllers\DoctorController;
use App\Modules\Prescription\Http\Controllers\PrescriptionController;

Route::middleware(['web', 'auth'])
    ->prefix('admin/prescription')
    ->name('admin.prescription.')
    ->group(function () {

        // Doctors
        Route::prefix('doctors')
            ->name('doctors.')
            ->group(function () {
                Route::get('/', [DoctorController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:doctors.view');

                Route::get('create', [DoctorController::class, 'create'])
                    ->name('create')
                    ->middleware('permission:doctors.create');

                Route::post('/', [DoctorController::class, 'store'])
                    ->name('store')
                    ->middleware('permission:doctors.create');

                Route::get('{doctor}/edit', [DoctorController::class, 'edit'])
                    ->name('edit')
                    ->middleware('permission:doctors.edit');

                Route::put('{doctor}', [DoctorController::class, 'update'])
                    ->name('update')
                    ->middleware('permission:doctors.edit');

                Route::delete('{doctor}', [DoctorController::class, 'destroy'])
                    ->name('destroy')
                    ->middleware('permission:doctors.delete');

                Route::get('{doctor}', [DoctorController::class, 'show'])
                    ->name('show')
                    ->middleware('permission:doctors.view');
            });

        // Prescriptions
        Route::get('/', [PrescriptionController::class, 'index'])
            ->name('index')
            ->middleware('permission:prescriptions.view');

        Route::get('create', [PrescriptionController::class, 'create'])
            ->name('create')
            ->middleware('permission:prescriptions.create');

        Route::post('/', [PrescriptionController::class, 'store'])
            ->name('store')
            ->middleware('permission:prescriptions.create');

        Route::get('{prescription}', [PrescriptionController::class, 'show'])
            ->name('show')
            ->middleware('permission:prescriptions.view');

        Route::get('{prescription}/edit', [PrescriptionController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:prescriptions.edit');

        Route::put('{prescription}', [PrescriptionController::class, 'update'])
            ->name('update')
            ->middleware('permission:prescriptions.edit');

        Route::post('{prescription}/link-sale', [PrescriptionController::class, 'linkSale'])
            ->name('link-sale')
            ->middleware('permission:prescriptions.edit');

        Route::get('{prescription}/print', [PrescriptionController::class, 'print'])
            ->name('print')
            ->middleware('permission:prescriptions.view');
    });














