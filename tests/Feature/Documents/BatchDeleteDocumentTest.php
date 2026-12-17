<?php

use App\Constants\Constants;
use Illuminate\Support\Facades\Storage;

test('it deletes multiple documents and removes their files from storage', function () {
    $path1 = "{$this->employee->ControlNo}/pds/doc-1.pdf";
    $path2 = "{$this->employee->ControlNo}/pds/doc-2.pdf";
    $path3 = "{$this->employee->ControlNo}/pds/doc-3.pdf";

    Storage::disk(Constants::EXTERNAL_DISK_NAME)->put($path1, 'content 1');
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->put($path2, 'content 2');
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->put($path3, 'content 3');

    $doc1 = createEmployeeDocument(['title' => 'doc-1.pdf', 'file_name' => 'doc-1.pdf', 'file_path' => $path1]);
    $doc2 = createEmployeeDocument(['title' => 'doc-2.pdf', 'file_name' => 'doc-2.pdf', 'file_path' => $path2]);
    $doc3 = createEmployeeDocument(['title' => 'doc-3.pdf', 'file_name' => 'doc-3.pdf', 'file_path' => $path3]);

    $response = $this->postJson(route('documents.batch-delete'), [
        'document_ids' => [$doc1->id, $doc2->id],
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true);

    $this->assertDatabaseMissing('tblEmployeeDocument', ['id' => $doc1->id]);
    $this->assertDatabaseMissing('tblEmployeeDocument', ['id' => $doc2->id]);
    $this->assertDatabaseHas('tblEmployeeDocument', ['id' => $doc3->id]);

    Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertMissing($path1);
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertMissing($path2);
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertExists($path3);
});

test('it deletes multiple documents even when some files are missing from storage', function () {
    $existingPath = "{$this->employee->ControlNo}/pds/existing.pdf";
    $missingPath = "{$this->employee->ControlNo}/pds/missing.pdf";

    Storage::disk(Constants::EXTERNAL_DISK_NAME)->put($existingPath, 'content');

    $doc1 = createEmployeeDocument(['title' => 'existing.pdf', 'file_name' => 'existing.pdf', 'file_path' => $existingPath]);
    $doc2 = createEmployeeDocument(['title' => 'missing.pdf', 'file_name' => 'missing.pdf', 'file_path' => $missingPath]);

    $response = $this->postJson(route('documents.batch-delete'), [
        'document_ids' => [$doc1->id, $doc2->id],
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true);

    $this->assertDatabaseMissing('tblEmployeeDocument', ['id' => $doc1->id]);
    $this->assertDatabaseMissing('tblEmployeeDocument', ['id' => $doc2->id]);

    Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertMissing($existingPath);
});

test('it prevents batch delete when document_ids is missing or empty', function () {
    $this->postJson(route('documents.batch-delete'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('document_ids');

    $this->postJson(route('documents.batch-delete'), ['document_ids' => []])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('document_ids');
});

test('it prevents batch delete when any document id does not exist', function () {
    $path = "{$this->employee->ControlNo}/pds/keep.pdf";
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->put($path, 'keep');

    $doc = createEmployeeDocument(['title' => 'keep.pdf', 'file_name' => 'keep.pdf', 'file_path' => $path]);

    $response = $this->postJson(route('documents.batch-delete'), [
        'document_ids' => [$doc->id, 999999],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrorFor('document_ids.1');

    $this->assertDatabaseHas('tblEmployeeDocument', ['id' => $doc->id]);
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertExists($path);
});
