<?php

use App\Http\Controllers\Superadmin\ActivityLogController;
use Illuminate\Support\Facades\Route;

Route::prefix('/activity-logs')
    ->middleware([
        'auth:sanctum',
        'isActive',
        'role:superadmin',
    ])
    ->name('activity-logs.')
    ->group(function () {
        Route::get('/', [ActivityLogController::class, 'index'])->name('index');
        Route::get('/{activity}', [ActivityLogController::class, 'show'])->name('show');
    });
