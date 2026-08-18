<?php

use App\Http\Controllers\PersonalInfoController;
use Illuminate\Support\Facades\Route;

Route::prefix('/pds')->group(function () {
    Route::get('/', [PersonalInfoController::class, 'index'])->name('index');
    Route::get('/{personalInfo}', [PersonalInfoController::class, 'show'])->name('show');
    Route::post('/{personalInfo}', [PersonalInfoController::class, 'update'])->name('update');
    Route::post('/', [PersonalInfoController::class, 'store'])->name('store');
    Route::post('/{personalInfo}/delete', [PersonalInfoController::class, 'destroy'])->name('destroy');

    // Route::post('/{personalInfo}/request-update', [PersonalInfoController::class, 'requestUpdate'])->name('request-update');
});
