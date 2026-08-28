<?php

use App\Http\Controllers\Lookup\LocationLookupController;
use App\Http\Controllers\Lookup\LookupController;
use Illuminate\Support\Facades\Route;

Route::prefix('lookups')->group(function () {
    // Geographic lookups
    Route::get('/regions', [LocationLookupController::class, 'regions'])->name('lookups.regions');
    Route::get('/provinces', [LocationLookupController::class, 'provinces'])->name('lookups.provinces');
    Route::get('/municipalities', [LocationLookupController::class, 'municipalities'])->name('lookups.municipalities');
    Route::get('/barangays', [LocationLookupController::class, 'barangays'])->name('lookups.barangays');

    // Reference table lookups
    Route::get('/branches', [LookupController::class, 'branches'])->name('lookups.branches');
    Route::get('/civil-services', [LookupController::class, 'civilServices'])->name('lookups.civil-services');
    Route::get('/educations', [LookupController::class, 'educations'])->name('lookups.educations');
    Route::get('/offices', [LookupController::class, 'offices'])->name('lookups.offices');
    Route::get('/salaries', [LookupController::class, 'salaries'])->name('lookups.salaries');
});
