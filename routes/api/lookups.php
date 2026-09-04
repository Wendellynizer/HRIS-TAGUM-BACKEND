<?php

use App\Http\Controllers\Lookup\AddressLookupController;
use App\Http\Controllers\Lookup\LookupController;
use Illuminate\Support\Facades\Route;

Route::prefix('lookups')->group(function () {
    // Address lookups
    Route::get('/regions', [AddressLookupController::class, 'regions'])->name('lookups.regions');
    Route::get('/provinces', [AddressLookupController::class, 'provinces'])->name('lookups.provinces');
    Route::get('/municipalities', [AddressLookupController::class, 'municipalities'])->name('lookups.municipalities');
    Route::get('/barangays', [AddressLookupController::class, 'barangays'])->name('lookups.barangays');

    // Reference table lookups
    Route::get('/branches', [LookupController::class, 'branches'])->name('lookups.branches');
    Route::get('/civil-services', [LookupController::class, 'civilServices'])->name('lookups.civil-services');
    Route::get('/educations', [LookupController::class, 'educations'])->name('lookups.educations');
    // Route::get('/salaries', [LookupController::class, 'salaries'])->name('lookups.salaries');

    Route::get('/status', [LookupController::class, 'workStatuses'])->name('lookups.status');
    // Route::get('/designations', [LookupController::class, 'designations'])->name('lookups.designations');
    Route::get('/offices', [LookupController::class, 'offices'])->name('lookups.offices');
    // Route::get('/divisions', [LookupController::class, 'divisions'])->name('lookups.divisions');
    Route::get('/sections', [LookupController::class, 'sections'])->name('lookups.sections');
    Route::get('/salary-schedules', [LookupController::class, 'salarySchedules'])->name('lookups.salary-schedules');
});
