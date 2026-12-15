<?php

use App\Models\EmployeeDocument;
use Illuminate\Support\Facades\Route;


Route::middleware([])->group(function () {

    Route::prefix('employee/{controlNo}/documents')->group(function () {
        Route::post('/', [EmployeeDocument::class, 'store']);
    });
});
