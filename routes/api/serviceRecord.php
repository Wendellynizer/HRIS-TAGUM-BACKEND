<?php

use App\Http\Controllers\ServiceChangeRequestController;
use App\Http\Controllers\ServiceRecord\ServiceController;
use App\Http\Controllers\ServiceRecord\ServiceRecordController;
use Illuminate\Support\Facades\Route;

Route::prefix('/service-records')->name('service-records.')->group(function () {
    // Services direct CRUD
    Route::get('/services/{service}', [ServiceController::class, 'show'])->name('services.show');
    Route::post('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
    Route::post('/services/{service}/delete', [ServiceController::class, 'destroy'])->name('services.destroy.post');
    Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');

    // Service change requests creation
    Route::post('/services/{service}/request-update', [ServiceChangeRequestController::class, 'requestUpdate'])->name('services.request-update');
    Route::post('/services/{service}/request-delete', [ServiceChangeRequestController::class, 'requestDelete'])->name('services.request-delete');

    // Change requests management
    Route::get('/requests/{serviceChangeRequest}', [ServiceChangeRequestController::class, 'show'])->name('requests.show');
    Route::post('/requests/{serviceChangeRequest}/approve', [ServiceChangeRequestController::class, 'approve'])->name('requests.approve');
    Route::post('/requests/{serviceChangeRequest}/reject', [ServiceChangeRequestController::class, 'reject'])->name('requests.reject');

    // Employee service records & requests
    Route::get('/', [ServiceRecordController::class, 'index'])->name('index');
    Route::get('/{employeeProfile}', [ServiceRecordController::class, 'show'])->name('show');
    Route::post('/{employeeProfile}/services', [ServiceController::class, 'store'])->name('services.store');
    Route::post('/{employeeProfile}/request-add', [ServiceChangeRequestController::class, 'requestAdd'])->name('employee.request-add');
});
