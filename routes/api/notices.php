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

Route::prefix('nosi')->group(function () {
    Route::get('/', [StepIncrementNoticeController::class, 'index'])->name('step-increment-notices.index');
    Route::post('/increase-step/{controlNo}', [StepIncrementNoticeController::class, 'increaseStep'])->name('step-increment-notices.increase-step');
    Route::post('/print-notices', [StepIncrementNoticeController::class, 'printStepIncrementNotices'])->name('print-step-increment-notices');
    Route::post('/{controlNo}', [StepIncrementNoticeController::class, 'show'])->name('show');
});
