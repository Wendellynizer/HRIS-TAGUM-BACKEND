<?php

use App\Http\Controllers\HrisUserController;
use Illuminate\Support\Facades\Route;

Route::prefix('/profile')
    ->middleware([
        'auth:sanctum',
        'isActive',
    ])
    ->name('profile.')
    ->group(function () {

        Route::get('/me', [HrisUserController::class, 'me'])->name('me');
        Route::post('/update', [HrisUserController::class, 'update'])->name('update');
        Route::post('/change-password', [HrisUserController::class, 'changePassword'])->name('change-password');
    });
