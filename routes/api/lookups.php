<?php

use App\Http\Controllers\Employee\ActiveEmployeeController;
use App\Http\Controllers\Lookup\AddressLookupController;
use App\Http\Controllers\Lookup\LookupController;
use App\Http\Controllers\Lookup\ModuleAccessLookupController;
use Illuminate\Support\Facades\Route;

Route::prefix('lookups')
    ->name('lookups.')
    ->group(function () {
        // Address lookups
        Route::get('/regions', [AddressLookupController::class, 'regions'])->name('regions');
        Route::get('/provinces', [AddressLookupController::class, 'provinces'])->name('provinces');
        Route::get('/municipalities', [AddressLookupController::class, 'municipalities'])->name('municipalities');
        Route::get('/barangays', [AddressLookupController::class, 'barangays'])->name('barangays');

        // Reference table lookups
        Route::get('/branches', [LookupController::class, 'branches'])->name('branches');
        Route::get('/civil-services', [LookupController::class, 'civilServices'])->name('civil-services');
        Route::get('/educations', [LookupController::class, 'educations'])->name('educations');
        // Route::get('/salaries', [LookupController::class, 'salaries'])->name('salaries');

        Route::get('/status', [LookupController::class, 'employeeStatuses'])->name('status');
        // Route::get('/designations', [LookupController::class, 'designations'])->name('designations');
        Route::get('/offices', [LookupController::class, 'offices'])->name('offices');
        // Route::get('/divisions', [LookupController::class, 'divisions'])->name('divisions');
        Route::get('/sections', [LookupController::class, 'sections'])->name('sections');
        Route::get('/salary-schedules', [LookupController::class, 'salarySchedules'])->name('salary-schedules');

        Route::get('/active-employees', [ActiveEmployeeController::class, 'list'])->name('active-employees');

        Route::get('/modules', [ModuleAccessLookupController::class, 'moduleAccesses'])->name('modules');
    });
