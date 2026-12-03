<?php

use App\Http\Controllers\Libraries\BranchController;
use App\Http\Controllers\Libraries\DesignationController;
use App\Http\Controllers\Libraries\DivisionController;
use App\Http\Controllers\Libraries\EligibilityController;
use App\Http\Controllers\Libraries\EmployeeStatusController;
use App\Http\Controllers\Libraries\OfficeController;
use App\Http\Controllers\Libraries\SalaryController;
use App\Http\Controllers\Libraries\SalaryScheduleController;
use App\Http\Controllers\Libraries\SectionController;
use App\Http\Controllers\Libraries\SignatoryAccountantController;
use App\Http\Controllers\Libraries\SignatoryAppointmentController;
use App\Http\Controllers\Libraries\SignatoryBudgetController;
use App\Http\Controllers\Libraries\SignatoryMayorController;
use App\Http\Controllers\Libraries\SignatoryViceMayorController;
use App\Http\Controllers\Libraries\UnitController;
use Illuminate\Support\Facades\Route;

Route::prefix('libraries')
    // ->middleware('auth:sanctum')
    ->group(function () {
        Route::get('/offices', [OfficeController::class, 'index'])->name('offices.index');
        Route::post('/offices', [OfficeController::class, 'store'])->name('offices.store');
        Route::get('/offices/{office}', [OfficeController::class, 'show'])->name('offices.show');
        Route::post('/offices/{office}', [OfficeController::class, 'update'])->name('offices.update');
        Route::post('/offices/{office}/delete', [OfficeController::class, 'destroy'])->name('offices.destroy');

        Route::get('/divisions', [DivisionController::class, 'index'])->name('divisions.index');
        Route::post('/divisions', [DivisionController::class, 'store'])->name('divisions.store');
        Route::get('/divisions/{division}', [DivisionController::class, 'show'])->name('divisions.show');
        Route::post('/divisions/{division}', [DivisionController::class, 'update'])->name('divisions.update');
        Route::post('/divisions/{division}/delete', [DivisionController::class, 'destroy'])->name('divisions.destroy');

        Route::get('/sections', [SectionController::class, 'index'])->name('sections.index');
        Route::post('/sections', [SectionController::class, 'store'])->name('sections.store');
        Route::get('/sections/{section}', [SectionController::class, 'show'])->name('sections.show');
        Route::post('/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
        Route::post('/sections/{section}/delete', [SectionController::class, 'destroy'])->name('sections.destroy');

        Route::get('/units', [UnitController::class, 'index'])->name('units.index');
        Route::post('/units', [UnitController::class, 'store'])->name('units.store');
        Route::get('/units/{unit}', [UnitController::class, 'show'])->name('units.show');
        Route::post('/units/{unit}', [UnitController::class, 'update'])->name('units.update');
        Route::post('/units/{unit}/delete', [UnitController::class, 'destroy'])->name('units.destroy');

        Route::get('/employee-statuses', [EmployeeStatusController::class, 'index'])->name('employee-statuses.index');
        Route::post('/employee-statuses', [EmployeeStatusController::class, 'store'])->name('employee-statuses.store');
        Route::get('/employee-statuses/{employee_status}', [EmployeeStatusController::class, 'show'])->name('employee-statuses.show');
        Route::post('/employee-statuses/{employee_status}', [EmployeeStatusController::class, 'update'])->name('employee-statuses.update');
        Route::post('/employee-statuses/{employee_status}/delete', [EmployeeStatusController::class, 'destroy'])->name('employee-statuses.destroy');

        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::get('/branches/{branch}', [BranchController::class, 'show'])->name('branches.show');
        Route::post('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::post('/branches/{branch}/delete', [BranchController::class, 'destroy'])->name('branches.destroy');

        Route::get('/eligibilities', [EligibilityController::class, 'index'])->name('eligibilities.index');
        Route::post('/eligibilities', [EligibilityController::class, 'store'])->name('eligibilities.store');
        Route::get('/eligibilities/{eligibility}', [EligibilityController::class, 'show'])->name('eligibilities.show');
        Route::post('/eligibilities/{eligibility}', [EligibilityController::class, 'update'])->name('eligibilities.update');
        Route::post('/eligibilities/{eligibility}/delete', [EligibilityController::class, 'destroy'])->name('eligibilities.destroy');

        Route::get('/designations', [DesignationController::class, 'index'])->name('designations.index');
        Route::post('/designations', [DesignationController::class, 'store'])->name('designations.store');
        Route::get('/designations/{designation}', [DesignationController::class, 'show'])->name('designations.show');
        Route::post('/designations/{designation}', [DesignationController::class, 'update'])->name('designations.update');
        Route::post('/designations/{designation}/delete', [DesignationController::class, 'destroy'])->name('designations.destroy');

        Route::get('/salaries', [SalaryController::class, 'index'])->name('salaries.index');
        Route::post('/salaries', [SalaryController::class, 'store'])->name('salaries.store');
        Route::get('/salaries/{salary}', [SalaryController::class, 'show'])->name('salaries.show');
        Route::post('/salaries/{salary}', [SalaryController::class, 'update'])->name('salaries.update');
        Route::post('/salaries/{salary}/delete', [SalaryController::class, 'destroy'])->name('salaries.destroy');

        Route::get('/salary-schedules', [SalaryScheduleController::class, 'index'])->name('salary-schedules.index');
        Route::post('/salary-schedules', [SalaryScheduleController::class, 'store'])->name('salary-schedules.store');
        Route::get('/salary-schedules/{employeeStatus}/{grade}', [SalaryScheduleController::class, 'show'])->name('salary-schedules.show');
        Route::post('/salary-schedules/update', [SalaryScheduleController::class, 'update'])->name('salary-schedules.update');
        Route::post('/salary-schedules/delete', [SalaryScheduleController::class, 'destroy'])->name('salary-schedules.destroy');

        Route::get('/signatory-mayor', [SignatoryMayorController::class, 'show'])->name('signatory-mayors.show');
        Route::post('/signatory-mayors', [SignatoryMayorController::class, 'update'])->name('signatory-mayors.update');

        Route::get('/signatory-vice-mayor', [SignatoryViceMayorController::class, 'show'])->name('signatory-vice-mayors.show');
        Route::post('/signatory-vice-mayor', [SignatoryViceMayorController::class, 'update'])->name('signatory-vice-mayors.update');

        Route::get('/signatory-budget', [SignatoryBudgetController::class, 'show'])->name('signatory-budgets.show');
        Route::post('/signatory-budget', [SignatoryBudgetController::class, 'update'])->name('signatory-budgets.update');

        Route::get('/signatory-accountant', [SignatoryAccountantController::class, 'show'])->name('signatory-accountants.show');
        Route::post('/signatory-accountant', [SignatoryAccountantController::class, 'update'])->name('signatory-accountants.update');

        Route::get('/signatory-appointment', [SignatoryAppointmentController::class, 'show'])->name('signatory-appointments.show');
        Route::post('/signatory-appointment', [SignatoryAppointmentController::class, 'update'])->name('signatory-appointments.update');
    });
