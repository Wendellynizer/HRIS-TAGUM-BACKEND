<?php

use App\Constants\Constants;
use App\Models\DocumentGroup;
use Illuminate\Support\Facades\Storage;

uses(Illuminate\Foundation\Testing\DatabaseTransactions::class);

test('it creates document group', function () {
    $documentGroup = [
        'name' => 'Example Document Group',
    ];

    $response = $this->postJson(route('create-group', '000001'), $documentGroup);

    $response->assertCreated();
    $this->assertDatabaseHas(
        'tblDocumentGroup',
        [
            'name' => 'Example Document Group',
            'employee_control_no' => '000001',
            'created_by' => $this->admin->id,
            'updated_by' => $this->admin->id
        ]
    );
});

test('it renames document group', function () {
    $documentGroup = [
        'name' => 'Example Document Group',
    ];

    $created = $this->postJson(route('create-group', '000001'), $documentGroup);
    $created->assertCreated();
    $groupId = $created->json('data.id');

    $response = $this->postJson(route('document-groups.rename-group', $groupId), ['name' => 'New Name']);

    $response->assertOk();
    $this->assertDatabaseHas(
        'tblDocumentGroup',
        [
            'id' => $groupId,
            'name' => 'New Name',
            'employee_control_no' => '000001',
            'updated_by' => $this->admin->id,
        ]
    );
});

test('it deletes document group and its documents and files', function () {
    $group = createDocumentGroup();
    $otherGroup = createDocumentGroup('000001', 'Other Group');

    $groupedDoc1 = createEmployeeDocument([
        'document_group_id' => $group->id,
        'file_path' => '000001/pds/grouped-1.pdf',
    ]);
    $groupedDoc2 = createEmployeeDocument([
        'document_group_id' => $group->id,
        'file_path' => '000001/pds/grouped-2.pdf',
    ]);
    $otherDoc = createEmployeeDocument([
        'document_group_id' => $otherGroup->id,
        'file_path' => '000001/pds/other.pdf',
    ]);

    Storage::disk(Constants::EXTERNAL_DISK_NAME)->put($groupedDoc1->file_path, 'a');
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->put($groupedDoc2->file_path, 'b');
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->put($otherDoc->file_path, 'c');

    $response = $this->postJson(route('document-groups.delete-group', $group->id));

    $response->assertOk()->assertJsonPath('success', true);
    $this->assertDatabaseMissing('tblDocumentGroup', ['id' => $group->id]);
    $this->assertDatabaseMissing('tblEmployeeDocument', ['id' => $groupedDoc1->id]);
    $this->assertDatabaseMissing('tblEmployeeDocument', ['id' => $groupedDoc2->id]);
    $this->assertDatabaseHas('tblEmployeeDocument', ['id' => $otherDoc->id]);

    Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertMissing($groupedDoc1->file_path);
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertMissing($groupedDoc2->file_path);
    Storage::disk(Constants::EXTERNAL_DISK_NAME)->assertExists($otherDoc->file_path);
});

test('it groups documents for the same employee', function () {
    $group = createDocumentGroup();
    $doc1 = createEmployeeDocument(['title' => 'doc-1.pdf']);
    $doc2 = createEmployeeDocument(['title' => 'doc-2.pdf']);
    $otherEmployeeDoc = createEmployeeDocument([
        'control_no' => '999999',
        'title' => 'foreign.pdf',
    ]);

    $response = $this->postJson(route('document-groups.group-documents', $group->id), [
        'document_ids' => [$doc1->id, $doc2->id, $otherEmployeeDoc->id],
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

test('it validates document_ids when grouping documents', function () {
    $group = createDocumentGroup();

    $response = $this->postJson(route('document-groups.group-documents', $group->id), [
        'document_ids' => [999999],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrorFor('document_ids.0');
});

test('it ungroups only documents belonging to the specified group', function () {
    $group = createDocumentGroup();
    $otherGroup = createDocumentGroup('000001', 'Other Group');

    $docInGroup = createEmployeeDocument(['document_group_id' => $group->id]);
    $keptInGroup = createEmployeeDocument(['document_group_id' => $group->id]);
    $docInOtherGroup = createEmployeeDocument(['document_group_id' => $otherGroup->id]);

    $response = $this->postJson(route('document-groups.ungroup-documents', $group->id), [
        'document_ids' => [$docInGroup->id, $docInOtherGroup->id],
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $docInGroup->id);

    $this->assertDatabaseHas('tblEmployeeDocument', [
        'id' => $docInGroup->id,
        'document_group_id' => null,
        'updated_by' => $this->admin->id,
    ]);
    $this->assertDatabaseHas('tblEmployeeDocument', [
        'id' => $keptInGroup->id,
        'document_group_id' => $group->id,
    ]);
    $this->assertDatabaseHas('tblEmployeeDocument', [
        'id' => $docInOtherGroup->id,
        'document_group_id' => $otherGroup->id,
    ]);
});

test('it returns empty data when ungrouping documents not in the group', function () {
    $group = createDocumentGroup();
    $otherGroup = createDocumentGroup('000001', 'Other Group');
    $docInOtherGroup = createEmployeeDocument(['document_group_id' => $otherGroup->id]);

    $response = $this->postJson(route('document-groups.ungroup-documents', $group->id), [
        'document_ids' => [$docInOtherGroup->id],
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(0, 'data');

    $this->assertDatabaseHas('tblEmployeeDocument', [
        'id' => $docInOtherGroup->id,
        'document_group_id' => $otherGroup->id,
    ]);
});

test('it shows only documents belonging to the group', function () {
    $group = createDocumentGroup();
    $otherGroup = createDocumentGroup('000001', 'Other Group');

    $doc1 = createEmployeeDocument(['document_group_id' => $group->id]);
    $doc2 = createEmployeeDocument(['document_group_id' => $group->id]);
    createEmployeeDocument(['document_group_id' => $otherGroup->id]);
    createEmployeeDocument(['document_group_id' => null]);

    $response = $this->getJson(route('document-groups.show-documents', $group->id));

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(2, 'data');

    $returnedIds = collect($response->json('data'))->pluck('id')->all();
    expect($returnedIds)->toEqualCanonicalizing([$doc1->id, $doc2->id]);
});

function createDocumentGroup(string $controlNo = '000001', string $name = 'Example Document Group'): DocumentGroup
{
    return DocumentGroup::create([
        'name' => $name,
        'employee_control_no' => $controlNo,
        'created_by' => test()->admin->id,
        'updated_by' => test()->admin->id,
    ]);
}
