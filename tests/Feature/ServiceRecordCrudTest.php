<?php

use App\Models\PersonalInfo;
use App\Models\Service;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->person = PersonalInfo::factory()->create([
        'ControlNo' => 'SR-TEST-001',
        'Surname' => 'Dela Cruz',
        'Firstname' => 'Juan',
    ]);

    $this->validServiceData = [
        'from_date' => '2024-01-01',
        'to_date' => '2024-12-31',
        'designation_code' => 'DEV',
        'designation' => 'Software Developer',
        'status_code' => 'REG',
        'status' => 'Regular',
        'office_code' => 'IT',
        'office' => 'IT Office',
        'branch_code' => 'BR-01',
        'branch' => 'Main Branch',
        'lv_remarks' => 'None',
        'rate_day' => '1000.00',
        'rate_month' => '22000.00',
        'rate_year' => '264000.00',
        'separation_date' => null,
        'separation_cause' => null,
        'app_code' => 1,
        'division_code' => 'DIV-01',
        'division' => 'Technology Division',
        'section_code' => 'SEC-01',
        'section' => 'Development Section',
        'plant_code' => 'PL-01',
        'renew' => 'No',
        'grade' => '12',
        'step' => '1',
        'charges' => 'General Fund',
    ];
});

test('store creates a new service record for employee profile', function () {
    $response = $this->postJson(route('service-records.services.store', $this->person), $this->validServiceData);

    $response->assertCreated()
        ->assertJson([
            'success' => true,
            'message' => 'Service record added successfully.',
        ])
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'pmid',
                'control_no',
                'from_date',
                'to_date',
                'designation',
                'designation_code',
                'status',
                'status_code',
                'office',
                'office_code',
                'branch',
                'branch_code',
                'rate_day',
                'rate_month',
                'rate_year',
                'division',
                'section',
                'grade',
                'step',
            ],
        ]);

    $createdPmid = $response->json('data.pmid');
    expect($createdPmid)->not->toBeNull();

    $this->assertDatabaseHas('xService', [
        'PMID' => $createdPmid,
        'ControlNo' => 'SR-TEST-001',
        'Designation' => 'Software Developer',
        'DesigCode' => 'DEV',
    ]);
});

test('store fails validation when required fields are missing', function () {
    $response = $this->postJson(route('service-records.services.store', $this->person), []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['from_date', 'to_date', 'designation', 'rate_day']);
});

test('store returns 404 for nonexistent employee profile', function () {
    $response = $this->postJson('/api/service-records/99999999/services', $this->validServiceData);

    $response->assertNotFound();
});

test('show returns service record data', function () {
    $service = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2023-01-01',
        'ToDate' => '2023-12-31',
        'DesigCode' => 'ENG',
        'Designation' => 'Civil Engineer',
        'StatCode' => 'REG',
        'Status' => 'Regular',
        'OffCode' => 'ENG-OFF',
        'Office' => 'Engineering Office',
        'BranCode' => 'BR-01',
        'Branch' => 'Main Branch',
        'RateDay' => 1200.00,
        'RateMon' => 26400.00,
        'RateYear' => 316800.00,
        'AppCode' => 2,
        'DivCode' => 'ENG-DIV',
        'Divisions' => 'Engineering',
        'SecCode' => 'ROAD-SEC',
        'Sections' => 'Roads',
        'Grades' => '15',
        'Steps' => '2',
    ]);

    $response = $this->getJson(route('service-records.services.show', $service));

    $response->assertOk()
        ->assertJson([
            'data' => [
                'pmid' => $service->PMID,
                'control_no' => $this->person->ControlNo,
                'designation' => 'Civil Engineer',
                'designation_code' => 'ENG',
                'grade' => '15',
                'step' => '2',
            ],
        ]);
});

test('show returns 404 for nonexistent service record', function () {
    $response = $this->getJson('/api/service-records/services/99999999');

    $response->assertNotFound();
});

test('update modifies specified fields of service record', function () {
    $service = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2023-01-01',
        'ToDate' => '2023-12-31',
        'DesigCode' => 'ENG',
        'Designation' => 'Civil Engineer',
        'StatCode' => 'REG',
        'Status' => 'Regular',
        'OffCode' => 'ENG-OFF',
        'Office' => 'Engineering Office',
        'BranCode' => 'BR-01',
        'Branch' => 'Main Branch',
        'RateDay' => 1200.00,
        'RateMon' => 26400.00,
        'RateYear' => 316800.00,
        'AppCode' => 2,
        'DivCode' => 'ENG-DIV',
        'Divisions' => 'Engineering',
        'SecCode' => 'ROAD-SEC',
        'Sections' => 'Roads',
        'Grades' => '15',
        'Steps' => '2',
    ]);

    $response = $this->postJson(route('service-records.services.update', $service), [
        'designation' => 'Senior Civil Engineer',
        'grade' => '18',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Service record updated successfully.',
            'data' => [
                'pmid' => $service->PMID,
                'designation' => 'Senior Civil Engineer',
                'grade' => '18',
            ],
        ]);

    $this->assertDatabaseHas('xService', [
        'PMID' => $service->PMID,
        'Designation' => 'Senior Civil Engineer',
        'Grades' => '18',
    ]);
});

test('update fails validation when payload has no valid mapped fields', function () {
    $service = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2023-01-01',
        'ToDate' => '2023-12-31',
        'DesigCode' => 'ENG',
        'Designation' => 'Civil Engineer',
        'StatCode' => 'REG',
        'Status' => 'Regular',
        'OffCode' => 'ENG-OFF',
        'Office' => 'Engineering Office',
        'BranCode' => 'BR-01',
        'Branch' => 'Main Branch',
        'RateDay' => 1200.00,
        'RateMon' => 26400.00,
        'RateYear' => 316800.00,
        'AppCode' => 2,
        'DivCode' => 'ENG-DIV',
        'Divisions' => 'Engineering',
        'SecCode' => 'ROAD-SEC',
        'Sections' => 'Roads',
        'Grades' => '15',
        'Steps' => '2',
    ]);

    $response = $this->postJson(route('service-records.services.update', $service), [
        'invalid_key' => 'some_value',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['fields']);
});

test('destroy deletes service record via DELETE method', function () {
    $service = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2023-01-01',
        'ToDate' => '2023-12-31',
        'DesigCode' => 'ENG',
        'Designation' => 'Civil Engineer',
        'StatCode' => 'REG',
        'Status' => 'Regular',
        'OffCode' => 'ENG-OFF',
        'Office' => 'Engineering Office',
        'BranCode' => 'BR-01',
        'Branch' => 'Main Branch',
        'RateDay' => 1200.00,
        'RateMon' => 26400.00,
        'RateYear' => 316800.00,
        'AppCode' => 2,
        'DivCode' => 'ENG-DIV',
        'Divisions' => 'Engineering',
        'SecCode' => 'ROAD-SEC',
        'Sections' => 'Roads',
        'Grades' => '15',
        'Steps' => '2',
    ]);

    $response = $this->deleteJson(route('service-records.services.destroy', $service));

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Service record deleted successfully.',
        ]);

    $this->assertDatabaseMissing('xService', [
        'PMID' => $service->PMID,
    ]);
});

test('destroy deletes service record via POST delete endpoint', function () {
    $service = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2023-01-01',
        'ToDate' => '2023-12-31',
        'DesigCode' => 'ENG',
        'Designation' => 'Civil Engineer',
        'StatCode' => 'REG',
        'Status' => 'Regular',
        'OffCode' => 'ENG-OFF',
        'Office' => 'Engineering Office',
        'BranCode' => 'BR-01',
        'Branch' => 'Main Branch',
        'RateDay' => 1200.00,
        'RateMon' => 26400.00,
        'RateYear' => 316800.00,
        'AppCode' => 2,
        'DivCode' => 'ENG-DIV',
        'Divisions' => 'Engineering',
        'SecCode' => 'ROAD-SEC',
        'Sections' => 'Roads',
        'Grades' => '15',
        'Steps' => '2',
    ]);

    $response = $this->postJson(route('service-records.services.destroy.post', $service));

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Service record deleted successfully.',
        ]);

    $this->assertDatabaseMissing('xService', [
        'PMID' => $service->PMID,
    ]);
});
