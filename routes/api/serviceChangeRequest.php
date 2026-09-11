<?php

use App\Http\Controllers\ServiceChangeRequestController;
use Illuminate\Support\Facades\Route;

Route::prefix('/service-change-requests')
    ->middleware([
        'auth:sanctum',
        'isActive',
    ])
    ->name('service-change-requests.')
    ->group(function () {

        Route::middleware('role:superadmin')->group(function () {
            Route::get('/', [ServiceChangeRequestController::class, 'index'])->name('index');
            Route::post('/{serviceChangeRequest}/approve', [ServiceChangeRequestController::class, 'approve'])->name('approve');
            Route::post('/{serviceChangeRequest}/reject', [ServiceChangeRequestController::class, 'reject'])->name('reject');
        });

        // Change request submissions
        Route::post('/request-add/{employee}', [ServiceChangeRequestController::class, 'requestAdd'])->name('request-add');
        Route::post('/request-update/{service}', [ServiceChangeRequestController::class, 'requestUpdate'])->name('request-update');
        Route::post('/request-delete/{service}', [ServiceChangeRequestController::class, 'requestDelete'])->name('request-delete');

        // View owned change requests
        Route::get('/owned', [ServiceChangeRequestController::class, 'getOwnedRequests'])->name('owned');

        // View single change request
        Route::get('/{serviceChangeRequest}', [ServiceChangeRequestController::class, 'show'])->name('show');
    });
