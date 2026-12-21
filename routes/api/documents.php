<?php

use App\Http\Controllers\Document\DocumentGroupController;
use App\Http\Controllers\Document\EmployeeDocumentController;
use Illuminate\Support\Facades\Route;


Route::middleware([
    'auth:sanctum',
    'isActive'
])->group(function () {

    Route::prefix('employee/{controlNo}/documents')->name('employee.documents.')->group(function () {
        Route::get('/', [EmployeeDocumentController::class, 'showRoot'])->name('show-root');
        Route::get('/category/{documentCategory}', [EmployeeDocumentController::class, 'showDocuments'])->name('show-documents-from-category');
        Route::post('/upload', [EmployeeDocumentController::class, 'upload'])->name('upload');
        Route::post('/batch-upload', [EmployeeDocumentController::class, 'batchUpload'])->name('batch-upload');
    });

    Route::prefix('documents')->name('documents.')->group(function () {
        Route::post('/batch-delete', [EmployeeDocumentController::class, 'batchDelete'])->name('batch-delete');
        Route::post('/move-to-category', [EmployeeDocumentController::class, 'moveToCategory'])->name('move-to-category');
        Route::post('/move-to-group', [EmployeeDocumentController::class, 'moveToGroup'])->name('move-to-group');
        Route::get('/{document}', [EmployeeDocumentController::class, 'showDocumentDetails'])->name('show-document-details');
        Route::post('/{document}/rename', [EmployeeDocumentController::class, 'rename'])->name('rename');
        Route::post('/{document}/delete', [EmployeeDocumentController::class, 'delete'])->name('delete');
    });

    Route::post('employee/{controlNo}/create-group', [DocumentGroupController::class, 'createGroup'])->name('create-group');

    Route::prefix('document-groups')->name('document-groups.')->group(function () {
        Route::get('/{documentGroup}', [DocumentGroupController::class, 'showDocuments'])->name('show-documents');
        Route::post('/{documentGroup}/group-documents', [DocumentGroupController::class, 'groupDocuments'])->name('group-documents');
        Route::post('/{documentGroup}/ungroup-documents', [DocumentGroupController::class, 'ungroupDocuments'])->name('ungroup-documents');
        Route::post('/{documentGroup}/rename', [DocumentGroupController::class, 'renameGroup'])->name('rename-group');
        Route::post('/{documentGroup}/delete', [DocumentGroupController::class, 'deleteGroup'])->name('delete-group');
    });
});
