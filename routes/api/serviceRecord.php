<?php

use App\Http\Controllers\ServiceRecord\ServiceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'isActive'])
    ->prefix('/service-records')
    ->name('service-records.')
    ->group(function () {
        // Services direct CRUD
        Route::post('/{employee}/services', [ServiceController::class, 'store'])
            ->middleware('module:servicerecords,add')
            ->name('services.store');

        Route::post('/services/{service}', [ServiceController::class, 'update'])
            ->middleware('module:servicerecords,edit')
            ->name('services.update');

        Route::post('/services/{service}/delete', [ServiceController::class, 'destroy'])
            ->middleware('module:servicerecords,delete')
            ->name('services.destroy');

        // Service & employee service records viewing
        Route::get('/', [ServiceController::class, 'index'])
            ->middleware('module:servicerecords,view')
            ->name('index');

        Route::get('/{employee}', [ServiceController::class, 'showEmployeeServices'])
            ->middleware('module:servicerecords,view')
            ->name('service-records.show');

        Route::get('/services/{service}', [ServiceController::class, 'show'])
            ->middleware('module:servicerecords,view')
            ->name('services.show');
    });
