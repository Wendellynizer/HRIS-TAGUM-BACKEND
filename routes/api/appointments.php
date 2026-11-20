<?php

use App\Http\Controllers\AppointmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('appointments')
    ->name('appointments.')
    // ->middleware([
    //     'auth:sanctum',
    //     'isActive',
    // ])
    ->group(function () {
        Route::get('/', [AppointmentController::class, 'index'])->name('index');
        Route::get('/{plantCodeId}', [AppointmentController::class, 'show'])->name('show');
        Route::post('/', [AppointmentController::class, 'create'])->name('create');
        Route::post('/{plantCodeId}', [AppointmentController::class, 'update'])->name('update');
        Route::post('/{plantCodeId}/delete', [AppointmentController::class, 'destroy'])->name('destroy');
    });
