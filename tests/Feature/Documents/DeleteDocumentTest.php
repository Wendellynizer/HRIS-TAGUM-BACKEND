<?php

use App\Constants\Constants;
use Illuminate\Support\Facades\Storage;

test('it deletes a document and removes its file from storage', function () {
    $filePath = "{$this->employee->ControlNo}/pds/hashed-name.pdf";
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->put($filePath, 'dummy pdf content');

    $document = createEmployeeDocument([
        'title' => 'pds.pdf',
        'file_path' => $filePath,
    ]);

    Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertExists($filePath);

    $response = $this->postJson(route('documents.delete', $document->id));

    $response->assertOk()
        ->assertJsonPath('success', true);

    $this->assertDatabaseMissing('tblEmployeeDocument', [
        'id' => $document->id,
    ]);

    Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertMissing($filePath);
});

test('it deletes a document even when its file is missing from storage', function () {
    $document = createEmployeeDocument([
        'title' => 'missing.pdf',
        'file_name' => 'missing-file.pdf',
        'file_path' => "{$this->employee->ControlNo}/pds/missing-file.pdf",
    ]);

    $response = $this->postJson(route('documents.delete', $document->id));

    $response->assertOk()
        ->assertJsonPath('success', true);

    $this->assertDatabaseMissing('tblEmployeeDocument', [
        'id' => $document->id,
    ]);
});

test('it returns not found when deleting a non-existent document', function () {
    $response = $this->postJson(route('documents.delete', 999999));

    $response->assertNotFound();
});
