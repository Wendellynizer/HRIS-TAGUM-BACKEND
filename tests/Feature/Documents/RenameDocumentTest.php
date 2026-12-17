<?php

test('it renames a document title', function () {
    $document = createEmployeeDocument();

    $response = $this->postJson(
        route('documents.rename', $document->id),
        ['file_name' => 'Updated PDS.pdf']
    );

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.title', 'Updated PDS.pdf');

    $this->assertDatabaseHas('tblEmployeeDocument', [
        'id' => $document->id,
        'title' => 'Updated PDS.pdf',
        'file_name' => 'hashed-name.pdf',
        'file_path' => "{$this->employee->ControlNo}/pds/hashed-name.pdf",
        'updated_by' => $this->admin->id,
    ]);
});

test('it prevents renaming when file_name is missing', function () {
    $document = createEmployeeDocument();

    $response = $this->postJson(route('documents.rename', $document->id), []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrorFor('file_name');

    $this->assertDatabaseHas('tblEmployeeDocument', [
        'id' => $document->id,
        'title' => 'original.pdf',
    ]);
});

test('it prevents renaming when file_name exceeds 255 characters', function () {
    $document = createEmployeeDocument();

    $response = $this->postJson(
        route('documents.rename', $document->id),
        ['file_name' => str_repeat('a', 256)]
    );

    $response->assertUnprocessable()
        ->assertJsonValidationErrorFor('file_name');
});

test('it returns not found when document does not exist', function () {
    $response = $this->postJson(
        route('documents.rename', 999999),
        ['file_name' => 'Updated PDS.pdf']
    );

    $response->assertNotFound();
});
