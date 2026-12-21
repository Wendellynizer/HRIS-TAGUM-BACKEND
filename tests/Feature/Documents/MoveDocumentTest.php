<?php

use App\Constants\Constants;
use App\Models\DocumentCategory;
use App\Models\DocumentGroup;
use Illuminate\Support\Facades\Storage;

test('it moves documents to another category and relocates files', function () {
    $targetCategory = DocumentCategory::firstOrCreate(
        ['key_name' => 'appointment'],
        ['name' => 'Appointment', 'is_active' => true]
    );

    $doc1 = createEmployeeDocument([
        'file_name' => 'doc-1.pdf',
        'file_path' => "{$this->employee->ControlNo}/pds/doc-1.pdf",
    ]);
    $doc2 = createEmployeeDocument([
        'file_name' => 'doc-2.pdf',
        'file_path' => "{$this->employee->ControlNo}/pds/doc-2.pdf",
    ]);

    $disk = Storage::disk(Constants::EXTERNAL_DISK_NAME);
    $disk->put($doc1->file_path, 'content-1');
    $disk->put($doc2->file_path, 'content-2');

    $response = $this->postJson(route('documents.move-to-category'), [
        'document_ids' => [$doc1->id, $doc2->id],
        'document_category_id' => $targetCategory->id,
    ]);

    $expectedPath1 = "{$this->employee->ControlNo}/appointment/doc-1.pdf";
    $expectedPath2 = "{$this->employee->ControlNo}/appointment/doc-2.pdf";

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(2, 'data');

    $this->assertDatabaseHas('tblEmployeeDocument', [
        'id' => $doc1->id,
        'document_category_id' => $targetCategory->id,
        'file_path' => $expectedPath1,
        'updated_by' => $this->admin->id,
    ]);
    $this->assertDatabaseHas('tblEmployeeDocument', [
        'id' => $doc2->id,
        'document_category_id' => $targetCategory->id,
        'file_path' => $expectedPath2,
        'updated_by' => $this->admin->id,
    ]);

    $disk->assertMissing($doc1->file_path);
    $disk->assertMissing($doc2->file_path);
    $disk->assertExists($expectedPath1);
    $disk->assertExists($expectedPath2);
});

test('it rejects moving documents to an inactive category', function () {
    $inactiveCategory = DocumentCategory::create([
        'key_name' => 'archived',
        'name' => 'Archived',
        'is_active' => false,
    ]);
    $doc = createEmployeeDocument();

    $response = $this->postJson(route('documents.move-to-category'), [
        'document_ids' => [$doc->id],
        'document_category_id' => $inactiveCategory->id,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrorFor('document_category_id');
});

test('it moves documents to another group for the same employee', function () {
    $group = DocumentGroup::create([
        'name' => 'Target Group',
        'employee_control_no' => $this->employee->ControlNo,
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
    ]);

    $doc1 = createEmployeeDocument();
    $doc2 = createEmployeeDocument();
    $otherEmployeeDoc = createEmployeeDocument(['control_no' => '999999']);

    $response = $this->postJson(route('documents.move-to-group'), [
        'document_ids' => [$doc1->id, $doc2->id, $otherEmployeeDoc->id],
        'document_group_id' => $group->id,
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(2, 'data');

    $this->assertDatabaseHas('tblEmployeeDocument', [
        'id' => $doc1->id,
        'document_group_id' => $group->id,
        'updated_by' => $this->admin->id,
    ]);
    $this->assertDatabaseHas('tblEmployeeDocument', [
        'id' => $doc2->id,
        'document_group_id' => $group->id,
        'updated_by' => $this->admin->id,
    ]);
    $this->assertDatabaseHas('tblEmployeeDocument', [
        'id' => $otherEmployeeDoc->id,
        'document_group_id' => null,
    ]);
});

test('it removes documents from group when document_group_id is null', function () {
    $group = DocumentGroup::create([
        'name' => 'Source Group',
        'employee_control_no' => $this->employee->ControlNo,
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
    ]);
    $doc = createEmployeeDocument(['document_group_id' => $group->id]);

    $response = $this->postJson(route('documents.move-to-group'), [
        'document_ids' => [$doc->id],
        'document_group_id' => null,
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.0.document_group_id', null);

    $this->assertDatabaseHas('tblEmployeeDocument', [
        'id' => $doc->id,
        'document_group_id' => null,
        'updated_by' => $this->admin->id,
    ]);
});

test('it validates document_ids when moving to group', function () {
    $response = $this->postJson(route('documents.move-to-group'), [
        'document_ids' => [999999],
        'document_group_id' => null,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrorFor('document_ids.0');
});
