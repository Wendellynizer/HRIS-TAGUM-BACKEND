<?php

use App\Http\Controllers\PDS\PDSController;
use App\Http\Controllers\PDS\PDSProfilePhotoController;
use Illuminate\Support\Facades\Route;

Route::prefix('/pds')
    // ->middleware('auth:sanctum')
    ->group(function () {
        Route::get('/', [PDSController::class, 'index'])->name('index');
        Route::get('/{personalInfo}', [PDSController::class, 'show'])->name('show');
        Route::post('/', [PDSController::class, 'store'])->name('store');
        Route::post('/{personalInfo}', [PDSController::class, 'update'])->name('update');
        Route::delete('/{personalInfo}', [PDSController::class, 'destroy'])->name('destroy');
        Route::post('/{personalInfo}/delete', [PDSController::class, 'destroy'])->name('destroy.post');

        Route::post('/{personalInfo}/upload-photo', [PDSProfilePhotoController::class, 'store'])->name('store.photo');
        Route::delete('/{personalInfo}/upload-photo', [PDSProfilePhotoController::class, 'destroy'])->name('destroy.photo');
    });
