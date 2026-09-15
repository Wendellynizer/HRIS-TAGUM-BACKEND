<?php

use App\Http\Controllers\PDS\PDSController;
use App\Http\Controllers\PDS\PDSProfilePhotoController;
use Illuminate\Support\Facades\Route;

Route::prefix('/pds')
    ->middleware([
        'auth:sanctum',
        'isActive',
    ])
    ->group(function () {
        Route::get('/', [PDSController::class, 'index'])
            ->middleware('module:employeesPDS,view')
            ->name('index');

        Route::get('/{personalInfo}', [PDSController::class, 'show'])
            ->middleware('module:employeesPDS,view')
            ->name('show');

        Route::post('/', [PDSController::class, 'store'])
            ->middleware('module:employeesPDS,add')
            ->name('store');

        Route::post('/{personalInfo}', [PDSController::class, 'update'])
            ->middleware('module:employeesPDS,edit')
            ->name('update');

        Route::delete('/{personalInfo}', [PDSController::class, 'destroy'])
            ->middleware('module:employeesPDS,delete')
            ->name('destroy');

        Route::post('/{personalInfo}/delete', [PDSController::class, 'destroy'])
            ->middleware('module:employeesPDS,delete')
            ->name('destroy.post');

        Route::post('/{personalInfo}/upload-photo', [PDSProfilePhotoController::class, 'store'])
            ->middleware('module:employeesPDS,edit')
            ->name('store.photo');

        Route::delete('/{personalInfo}/upload-photo', [PDSProfilePhotoController::class, 'destroy'])
            ->middleware('module:employeesPDS,edit')
            ->name('destroy.photo');
    });
