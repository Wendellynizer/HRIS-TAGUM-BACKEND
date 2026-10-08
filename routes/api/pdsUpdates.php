<?php

use App\Http\Controllers\PDS\PDSUpdateController;
use Illuminate\Support\Facades\Route;

Route::prefix('/pds')
    ->middleware([
        // 'auth:sanctum',
        // 'isActive',
    ])
    ->group(function () {
        // pds update request approval
        Route::get('/request-updates/employees', [PDSUpdateController::class, 'getEmployeesWithPendingUpdates'])
            ->middleware('module:employeesPDS,view')
            ->name('updates.index');
        Route::get('/request-updates/{employee}', [PDSUpdateController::class, 'show'])
            ->middleware('module:employeesPDS,view')
            ->name('updates.show');
        Route::post('/request-updates/{section}/{id}/approve', [PDSUpdateController::class, 'approve'])
            ->middleware('module:employeesPDS,edit')
            ->name('updates.approve');
        Route::post('/request-updates/{section}/{id}/reject', [PDSUpdateController::class, 'reject'])
            ->middleware('module:employeesPDS,edit')
            ->name('updates.reject');
    });
