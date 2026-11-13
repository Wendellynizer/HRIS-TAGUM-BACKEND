<?php

use App\Http\Controllers\DraftController;
use Illuminate\Support\Facades\Route;

Route::prefix('drafts')
    ->name('drafts.')
    // ->middleware([
    //     'auth:sanctum',
    //     'isActive',
    // ])
    ->group(function () {
        Route::get('/', [DraftController::class, 'index'])->name('index');
        Route::post('/', [DraftController::class, 'store'])->name('store');
        Route::get('/{draft}', [DraftController::class, 'show'])->name('show');
        Route::post('/{draft}', [DraftController::class, 'update'])->name('update');
        Route::post('/{draft}/delete', [DraftController::class, 'destroy'])->name('destroy');
    });
