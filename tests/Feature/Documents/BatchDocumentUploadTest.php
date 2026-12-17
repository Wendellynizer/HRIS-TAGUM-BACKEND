<?php

use App\Constants\Constants;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;

uses(DatabaseTransactions::class);


test('it upload batch files sucessfully (image and pdf separated)', function () {
    $files = [
        'document_category_id' => $this->category->id,
        'files' => [
            UploadedFile::fake()->create('profile.png', 100, 'image/png'),
            UploadedFile::fake()->create('signature.png', 100, 'image/png'),
        ],
    ];

    $pdfFiles = [
        'document_category_id' => $this->category->id,
        'files' => [
            UploadedFile::fake()->create('file1.pdf', 5 * 1024, 'application/pdf'),
            UploadedFile::fake()->create('file2.pdf', 5 * 1024, 'application/pdf'),
        ],
    ];

    $response = $this->postJson(route('employee.documents.batch-upload', $this->employee->ControlNo), $files);
    $pdfResponse = $this->postJson(route('employee.documents.batch-upload', $this->employee->ControlNo), $pdfFiles);

    $response->assertCreated()->assertJsonCount(2, 'data');
    $pdfResponse->assertCreated()->assertJsonCount(2, 'data');

    $this->assertDatabaseCount('tblEmployeeDocument', 4);

    foreach (['profile.png', 'signature.png', 'file1.pdf', 'file2.pdf'] as $title) {
        $this->assertDatabaseHas('tblEmployeeDocument', [
            'control_no' => $this->employee->ControlNo,
            'document_category_id' => $this->category->id,
            'title' => $title,
        ]);
    }

    $paths = array_merge(
        $response->json('data.*.file_path'),
        $pdfResponse->json('data.*.file_path')
    );

    expect($paths)->toHaveCount(4);

    foreach ($paths as $path) {
        Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertExists($path);
    }
});

test('it uploads mixed image and pdf files in one batch', function () {
    $response = submitBatchUploadResponse(
        [
            UploadedFile::fake()->create('photo.png', 100, 'image/png'),
            UploadedFile::fake()->create('document.pdf', 500, 'application/pdf'),
        ],
        $this->employee->ControlNo,
        $this->category->id,
    );

    $response->assertCreated()->assertJsonCount(2, 'data');

    $this->assertDatabaseCount('tblEmployeeDocument', 2);

    foreach (['photo.png', 'document.pdf'] as $title) {
        $this->assertDatabaseHas('tblEmployeeDocument', [
            'control_no' => $this->employee->ControlNo,
            'document_category_id' => $this->category->id,
            'title' => $title,
        ]);
    }

    $paths = $response->json('data.*.file_path');
    expect($paths)->toHaveCount(2);

    foreach ($paths as $path) {
        Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertExists($path);
    }
});

test('it prevents batch upload when any file is not an image or pdf', function () {
    $response = submitBatchUploadResponse(
        [
            UploadedFile::fake()->create('photo.png', 100, 'image/png'),
            UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload'),
        ],
        $this->employee->ControlNo,
        $this->category->id,
    );

    $response->assertUnprocessable()
        ->assertJsonValidationErrorFor('files.1');

    $this->assertDatabaseCount('tblEmployeeDocument', 0);
    expect(Storage::disk(Constants::EXTERNAL_DISK_NAME)->allFiles())->toBeEmpty();
});

test('it prevents batch upload when any file exceeds max upload size', function () {
    $response = submitBatchUploadResponse(
        [
            UploadedFile::fake()->create('oversized.pdf', Constants::MAX_FILE_SIZE_UPLOAD + 1, 'application/pdf'),
            UploadedFile::fake()->create('valid.png', 100, 'image/png'),
        ],
        $this->employee->ControlNo,
        $this->category->id,
    );

    $response->assertUnprocessable()
        ->assertJsonValidationErrorFor('files.0');

    $this->assertDatabaseCount('tblEmployeeDocument', 0);
    expect(Storage::disk(Constants::EXTERNAL_DISK_NAME)->allFiles())->toBeEmpty();
});

function submitBatchUploadResponse(array $files, string $controlNo, int|string $documentCategoryId)
{
    return test()->postJson(
        route('employee.documents.batch-upload', $controlNo),
        [
            'document_category_id' => $documentCategoryId,
            'files' => $files,
        ]
    );
}
