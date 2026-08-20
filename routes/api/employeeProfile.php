<?php

use App\Http\Controllers\Employee\EmployeeProfileController;
use App\Http\Controllers\RemarkController;
use Illuminate\Support\Facades\Route;

Route::prefix('/employee-profile')->group(function () {
    Route::get('/', [EmployeeProfileController::class, 'index'])->name('index');
    // Route::post('/', [EmployeeProfileController::class, 'store']);
    Route::get('/{employeeProfile}', [EmployeeProfileController::class, 'show'])->name('show');
    Route::post('/{employeeProfile}', [EmployeeProfileController::class, 'update'])->name('update');
    // Route::delete('/{employeeProfile}', [EmployeeProfileController::class, 'destroy']);

    Route::post('/{employeeProfile}/remarks', [RemarkController::class, 'store'])->name('remarks.store');
    Route::post('/remarks/{remark}', [RemarkController::class, 'update'])->name('remarks.update');
    Route::post('/remarks/{remark}/delete', [RemarkController::class, 'destroy'])->name('remarks.destroy');
});
