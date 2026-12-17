<?php

use App\Constants\Constants;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;

uses(DatabaseTransactions::class);


//* 1
test('it uploads employee image document', function () {
    $file = UploadedFile::fake()->create('image.png', 100, 'image/png');

    $response = submitUploadResponse($file, $this->employee->ControlNo, $this->category->id);

    $response->assertCreated();
    $this->assertDatabaseHas(
        'tblEmployeeDocument',
        [
            'control_no' => $this->employee->ControlNo,
            'file_name' => $response->json('data.file_name'),
        ]
    );
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertExists($response->json('data.file_path'));
});

//* 2
test('it uploads employee pdf document', function () {
    $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

    $response = submitUploadResponse($file, $this->employee->ControlNo, $this->category->id);

    $response->assertCreated();
    $this->assertDatabaseHas(
        'tblEmployeeDocument',
        [
            'control_no' => $this->employee->ControlNo,
            'file_name' => $response->json('data.file_name'),
        ]
    );
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertExists($response->json('data.file_path'));
});

//* 3
test('it prevents upload when file is 10MB or above', function () {
    $file = UploadedFile::fake()->create('image.jpeg', 12 * 1024, 'image/jpeg');

    $response = submitUploadResponse($file, $this->employee->ControlNo, $this->category->id);

    $response->assertUnprocessable()
        ->assertJsonValidationErrorFor('file');
    $this->assertDatabaseCount('tblEmployeeDocument', 0);
    expect(Storage::disk(Constants::EXTERNAL_DISK_NAME)->allFiles())->toBeEmpty();
});

test('it only allowes image and pdf files', function () {
    $file = UploadedFile::fake()->create('file.exe', 1024, 'application/x-msdownload');

    $response = submitUploadResponse($file, $this->employee->ControlNo, $this->category->id);

    $response->assertUnprocessable()
        ->assertJsonValidationErrorFor('file');
});

function submitUploadResponse(UploadedFile $file, string $controlNo, string $documentCategoryId)
{
    return test()->postJson(
        route('employee.documents.upload', $controlNo),
        [
            'file' => $file,
            'document_category_id' => $documentCategoryId,
        ]
    );
}
