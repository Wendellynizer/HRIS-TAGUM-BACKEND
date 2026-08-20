<?php

use App\Http\Controllers\ServiceRecord\ServiceController;
use App\Http\Controllers\ServiceRecord\ServiceRecordController;
use Illuminate\Support\Facades\Route;

Route::prefix('/service-record')->group(function () {
    Route::get('/', [ServiceRecordController::class, 'index'])->name('index');
    Route::get('/{employeeProfile}', [ServiceRecordController::class, 'show'])->name('show'); // show all list of services + employee details
    Route::post('/{employeeProfile}/services', [ServiceController::class, 'store'])->name('store');

    Route::get('/services/{service}', [ServiceController::class, 'show'])->name('service.show');
    Route::post('/services/{service}', [ServiceController::class, 'update'])->name('service.update');
    Route::post('/services/{service}/delete', [ServiceController::class, 'destroy'])->name('service.destroy');
});
