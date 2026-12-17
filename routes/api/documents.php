<?php

use App\Http\Controllers\Document\EmployeeDocumentController;
use Illuminate\Support\Facades\Route;


Route::middleware([])->group(function () {

    Route::prefix('employee/{controlNo}/documents')->name('employee.documents.')->group(function () {
        Route::get('/', [EmployeeDocumentController::class, 'showDocumentCategories'])->name('show-document-categories');
        Route::get('/category/{documentCategory}', [EmployeeDocumentController::class, 'showDocuments'])->name('show-documents-from-category');
        Route::post('/upload', [EmployeeDocumentController::class, 'upload'])->name('upload');
        Route::post('/batch-upload', [EmployeeDocumentController::class, 'batchUpload'])->name('batch-upload');
    });

    Route::prefix('documents')->name('documents.')->group(function () {
        Route::post('/batch-delete', [EmployeeDocumentController::class, 'batchDelete'])->name('batch-delete');
        Route::get('/{document}', [EmployeeDocumentController::class, 'showDocumentDetails'])->name('show-document-details');
        Route::post('/{document}/rename', [EmployeeDocumentController::class, 'rename'])->name('rename');
        Route::post('/{document}/delete', [EmployeeDocumentController::class, 'delete'])->name('delete');
    });

    Route::prefix('document-group')->name('document-group.')->group(function () {
        //
    });
});
