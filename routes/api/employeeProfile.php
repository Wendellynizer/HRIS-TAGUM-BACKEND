<?php

use App\Http\Controllers\EmployeeProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('/employee-profile')->group(function () {
    Route::get('/', [EmployeeProfileController::class, 'index']);
    // Route::post('/', [EmployeeProfileController::class, 'store']);
    Route::get('/{employeeProfile}', [EmployeeProfileController::class, 'show']);
    Route::post('/{employeeProfile}', [EmployeeProfileController::class, 'update']);
    // Route::delete('/{employeeProfile}', [EmployeeProfileController::class, 'destroy']);
});
