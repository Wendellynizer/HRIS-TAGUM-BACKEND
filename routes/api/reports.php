<?php

use App\Http\Controllers\Report\ReportController;
use App\Http\Controllers\Report\ReportTemplateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'isActive'])
    ->prefix('reports')
    ->name('reports.')
    ->group(function () {
        Route::get('/schema', [ReportController::class, 'schema'])->name('schema');
        Route::get('/data', [ReportController::class, 'data'])->name('data');

        Route::prefix('templates')->name('templates.')->group(function () {
            Route::get('/', [ReportTemplateController::class, 'index'])->name('index');
            Route::post('/', [ReportTemplateController::class, 'store'])->name('store');
            Route::put('/{template}', [ReportTemplateController::class, 'update'])->name('update');
            Route::delete('/{template}', [ReportTemplateController::class, 'destroy'])->name('destroy');
        });
    });
