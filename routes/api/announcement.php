<?php

use App\Http\Controllers\AnnouncementController;
use Illuminate\Support\Facades\Route;

Route::prefix('announcements')
    ->name('announcements.')
    ->middleware([
        'auth:sanctum',
        'isActive',
    ])
    ->group(function () {
        Route::get('/', [AnnouncementController::class, 'index'])->name('index');
        Route::post('/', [AnnouncementController::class, 'store'])->name('store');
        Route::get('/{announcement}', [AnnouncementController::class, 'show'])->name('show');
        Route::post('/{announcement}', [AnnouncementController::class, 'update'])->name('update');
        Route::post('/{announcement}/delete', [AnnouncementController::class, 'destroy'])->name('delete');
    });
