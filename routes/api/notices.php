<?php

use App\Http\Controllers\SalaryAdjustmentNoticeController;
use App\Http\Controllers\StepIncrementNoticeController;
use Illuminate\Support\Facades\Route;

Route::prefix('nosa')->group(function () {
    Route::get('/', [SalaryAdjustmentNoticeController::class, 'index'])->name('salary-adjustment-notices.index');
    Route::post('/print', [SalaryAdjustmentNoticeController::class, 'getPrintNosaDetails'])->name('get-nosa-details');
    // Route::post('/update-salary', [SalaryAdjustmentNoticeController::class, 'updateSalary'])->name('update-salary');
    Route::post('/update-all-salary', [SalaryAdjustmentNoticeController::class, 'updateAllSalary'])->name('update-all-salary');
});

Route::prefix('step-increment-notices')->group(function () {
    Route::get('/', [StepIncrementNoticeController::class, 'index'])->name('step-increment-notices.index');
});
