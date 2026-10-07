<?php

use App\Http\Controllers\PDS\ChildrenController;
use App\Http\Controllers\PDS\CivilServiceController;
use App\Http\Controllers\PDS\EducationController;
use App\Http\Controllers\PDS\NgoController;
use App\Http\Controllers\PDS\NonAcademicController;
use App\Http\Controllers\PDS\OrganizationController;
use App\Http\Controllers\PDS\PDSController;
use App\Http\Controllers\PDS\PDSProfilePhotoController;
use App\Http\Controllers\PDS\ReferenceController;
use App\Http\Controllers\PDS\SkillsController;
use App\Http\Controllers\PDS\TrainingsController;
use App\Http\Controllers\PDS\WorkExperienceController;
use Illuminate\Support\Facades\Route;

Route::prefix('/pds')
    ->middleware([
        'auth:sanctum',
        'isActive',
    ])
    ->group(function () {
        Route::get('/', [PDSController::class, 'index'])
            ->middleware('module:employeesPDS,view')
            ->name('index');

        Route::get('/{personalInfo}', [PDSController::class, 'show'])
            ->middleware('module:employeesPDS,view')
            ->name('show');

        Route::post('/', [PDSController::class, 'store'])
            ->middleware('module:employeesPDS,add')
            ->name('store');

        Route::post('/{personalInfo}', [PDSController::class, 'update'])
            ->middleware('module:employeesPDS,edit')
            ->name('update');

        // children
        Route::post('/{employee}/children', [ChildrenController::class, 'store'])
            ->middleware('module:employeesPDS,edit')
            ->name('children.store');
        Route::post('/{child}/children/update', [ChildrenController::class, 'update'])
            ->middleware('module:employeesPDS,edit')
            ->name('children.update');
        Route::post('/{child}/children/delete', [ChildrenController::class, 'destroy'])
            ->middleware('module:employeesPDS,edit')
            ->name('children.destroy');

        // education
        Route::post('/{employee}/education', [EducationController::class, 'store'])
            ->middleware('module:employeesPDS,edit')
            ->name('education.store');
        Route::post('/{education}/education/update', [EducationController::class, 'update'])
            ->middleware('module:employeesPDS,edit')
            ->name('education.update');
        Route::post('/{education}/education/delete', [EducationController::class, 'destroy'])
            ->middleware('module:employeesPDS,edit')
            ->name('education.destroy');

        // civil service
        Route::post('/{employee}/civil-service', [CivilServiceController::class, 'store'])
            ->middleware('module:employeesPDS,edit')
            ->name('civil_service.store');
        Route::post('/{civilService}/civil-service/update', [CivilServiceController::class, 'update'])
            ->middleware('module:employeesPDS,edit')
            ->name('civil_service.update');
        Route::post('/{civilService}/civil-service/delete', [CivilServiceController::class, 'destroy'])
            ->middleware('module:employeesPDS,edit')
            ->name('civil_service.destroy');

        // work experience
        Route::post('/{employee}/work-experience', [WorkExperienceController::class, 'store'])
            ->middleware('module:employeesPDS,edit')
            ->name('work_experience.store');
        Route::post('/{workExperience}/work-experience/update', [WorkExperienceController::class, 'update'])
            ->middleware('module:employeesPDS,edit')
            ->name('work_experience.update');
        Route::post('/{workExperience}/work-experience/delete', [WorkExperienceController::class, 'destroy'])
            ->middleware('module:employeesPDS,edit')
            ->name('work_experience.destroy');

        Route::delete('/{personalInfo}', [PDSController::class, 'destroy'])
            ->middleware('module:employeesPDS,delete')
            ->name('destroy');

        Route::post('/{personalInfo}/delete', [PDSController::class, 'destroy'])
            ->middleware('module:employeesPDS,delete')
            ->name('destroy.post');

        Route::post('/{personalInfo}/upload-photo', [PDSProfilePhotoController::class, 'store'])
            ->middleware('module:employeesPDS,edit')
            ->name('store.photo');

        Route::delete('/{personalInfo}/upload-photo', [PDSProfilePhotoController::class, 'destroy'])
            ->middleware('module:employeesPDS,edit')
            ->name('destroy.photo');

        // ngo
        Route::post('/{employee}/ngo', [NgoController::class, 'store'])
            ->middleware('module:employeesPDS,edit')
            ->name('ngo.store');
        Route::post('/{ngo}/ngo/update', [NgoController::class, 'update'])
            ->middleware('module:employeesPDS,edit')
            ->name('ngo.update');
        Route::post('/{ngo}/ngo/delete', [NgoController::class, 'destroy'])
            ->middleware('module:employeesPDS,edit')
            ->name('ngo.destroy');

        // training
        Route::post('/{employee}/training', [TrainingsController::class, 'store'])
            ->middleware('module:employeesPDS,edit')
            ->name('training.store');
        Route::post('/{training}/training/update', [TrainingsController::class, 'update'])
            ->middleware('module:employeesPDS,edit')
            ->name('training.update');
        Route::post('/{training}/training/delete', [TrainingsController::class, 'destroy'])
            ->middleware('module:employeesPDS,edit')
            ->name('training.destroy');
        // skills
        Route::post('/{employee}/skills', [SkillsController::class, 'store'])
            ->middleware('module:employeesPDS,edit')
            ->name('skills.store');
        Route::post('/{skill}/skills/update', [SkillsController::class, 'update'])
            ->middleware('module:employeesPDS,edit')
            ->name('skills.update');
        Route::post('/{skill}/skills/delete', [SkillsController::class, 'destroy'])
            ->middleware('module:employeesPDS,edit')
            ->name('skills.destroy');

        // non-academic
        Route::post('/{employee}/non-academic', [NonAcademicController::class, 'store'])
            ->middleware('module:employeesPDS,edit')
            ->name('non_academic.store');
        Route::post('/{nonAcademic}/non-academic/update', [NonAcademicController::class, 'update'])
            ->middleware('module:employeesPDS,edit')
            ->name('non_academic.update');
        Route::post('/{nonAcademic}/non-academic/delete', [NonAcademicController::class, 'destroy'])
            ->middleware('module:employeesPDS,edit')
            ->name('non_academic.destroy');

        // organization
        Route::post('/{employee}/organization', [OrganizationController::class, 'store'])
            ->middleware('module:employeesPDS,edit')
            ->name('organization.store');
        Route::post('/{organization}/organization/update', [OrganizationController::class, 'update'])
            ->middleware('module:employeesPDS,edit')
            ->name('organization.update');
        Route::post('/{organization}/organization/delete', [OrganizationController::class, 'destroy'])
            ->middleware('module:employeesPDS,edit')
            ->name('organization.destroy');

        // reference
        Route::post('/{employee}/reference', [ReferenceController::class, 'store'])
            ->middleware('module:employeesPDS,edit')
            ->name('reference.store');
        Route::post('/{reference}/reference/update', [ReferenceController::class, 'update'])
            ->middleware('module:employeesPDS,edit')
            ->name('reference.update');
        Route::post('/{reference}/reference/delete', [ReferenceController::class, 'destroy'])
            ->middleware('module:employeesPDS,edit')
            ->name('reference.destroy');

        // pds update request approval
    });
