<?php

use App\Http\Controllers\ServiceRecord\ServiceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'isActive'])
    ->prefix('/service-records')
    ->name('service-records.')
    ->group(function () {
        // Services direct CRUD (SuperAdmin only)
        Route::middleware('role:superadmin')->group(function () {
            Route::post('/{employee}/services', [ServiceController::class, 'store'])->name('services.store');
            Route::post('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
            Route::post('/services/{service}/delete', [ServiceController::class, 'destroy'])->name('services.destroy');
        });

        // Service & employee service records viewing (All authenticated)
        Route::get('/', [ServiceController::class, 'index'])->name('index');
        Route::get('/{employee}', [ServiceController::class, 'showEmployeeServices'])->name('service-records.show');
        Route::get('/services/{service}', [ServiceController::class, 'show'])->name('services.show');
    });
