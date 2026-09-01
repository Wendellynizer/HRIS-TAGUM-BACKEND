<?php

use App\Http\Controllers\PDS\PDSController;
use App\Http\Controllers\PDS\PDSProfilePhotoController;
use App\Http\Controllers\PersonalInfoController;
use Illuminate\Support\Facades\Route;

Route::prefix('/pds')->group(function () {
    Route::get('/', [PDSController::class, 'index'])->name('index');
    Route::get('/{personalInfo}', [PersonalInfoController::class, 'show'])->name('show');
    Route::post('/', [PersonalInfoController::class, 'store'])->name('store');
    Route::post('/{personalInfo}', [PersonalInfoController::class, 'update'])->name('update');
    Route::delete('/{personalInfo}', [PersonalInfoController::class, 'destroy'])->name('destroy');
    Route::post('/{personalInfo}/delete', [PersonalInfoController::class, 'destroy'])->name('destroy.post');

    Route::post('/{personalInfo}/upload-photo', [PDSProfilePhotoController::class, 'store'])->name('store.photo');
    Route::delete('/{personalInfo}/upload-photo', [PDSProfilePhotoController::class, 'destroy'])->name('destroy.photo');
});
