<?php

use App\Models\EmployeeCivilService;
use App\Models\EmployeeEducation;
use App\Models\PersonalInfo;
use App\Models\PersonalInfoAdditional;
use App\Models\Remark;
use App\Models\Service;
use App\Models\Training;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->person = PersonalInfo::factory()->create([
        'ControlNo' => 'EMP-SHOW-001',
        'Surname' => 'Dela Cruz',
        'Firstname' => 'Juan',
        'MIddlename' => 'Protacio',
        'Pics' => 'pds-profile-photo/emp_show.jpg',
        'Sex' => 'Male',
        'CivilStatus' => 'Single',
        'BloodType' => 'O+',
        'BirthDate' => '1990-05-15',
        'BirthPlace' => 'Tagum City',
        'Address' => 'Mankilam, Tagum City',
        'FatherName' => 'Dela Cruz',
        'MotherName' => 'Dela Cruz',
    ]);

    PersonalInfoAdditional::create([
        'ControlNo' => 'EMP-SHOW-001',
        'FatherFirstname' => 'Pedro',
        'FatherMiddlename' => 'Santos',
        'MotherFirstname' => 'Maria',
        'MotherMiddlename' => 'Reyes',
    ]);

    EmployeeEducation::create([
        'ControlNo' => 'EMP-SHOW-001',
        'Education' => 'College',
        'School' => 'University of Mindanao',
        'Degree' => 'BS Computer Science',
        'Graduated' => '2012',
    ]);

    EmployeeCivilService::create([
        'ControlNo' => 'EMP-SHOW-001',
        'CivilServe' => 'Career Service Professional',
    ]);

    Training::create([
        'ControlNo' => 'EMP-SHOW-001',
        'Training' => 'Laravel Advanced',
        'Dates' => '3 days',
        'DateFrom' => '2023-06-01',
        'DateTo' => '2023-06-03',
    ]);

    Service::create([
        'ControlNo' => 'EMP-SHOW-001',
        'FromDate' => '2020-01-01',
        'ToDate' => '2023-12-31',
        'DesigCode' => 'DEV',
        'Designation' => 'Computer Programmer',
        'StatCode' => 'REG',
        'Status' => 'Permanent',
        'OffCode' => 'ICTMO',
        'Office' => 'ICTMO',
        'BranCode' => 'BR-01',
        'Branch' => 'Main',
        'AppCode' => 1,
        'DivCode' => 'DIV-01',
        'Divisions' => 'IT',
        'SecCode' => 'SEC-01',
        'Sections' => 'Dev',
        'RateDay' => '1000.00',
        'RateMon' => '22000.00',
        'RateYear' => '264000.00',
        'Grades' => '15',
        'Steps' => '2',
        'SepDate' => null,
    ]);

    Remark::create([
        'Controlno' => 'EMP-SHOW-001',
        'Remarks' => 'Commended for excellent service',
        'Rdate' => '2023-08-01',
    ]);
});

test('employee profile show returns snake_case attributes and relations', function () {
    $response = $this->getJson("/api/employee-profile/{$this->person->PMID}");

    $response->assertOk()
        ->assertJsonStructure([
            'id',
            'control_no',
            'profile_picture',
            'fullname',
            'sex',
            'civil_status',
            'blood_type',
            'birth_date',
            'birth_place',
            'address',
            'father_fullname',
            'mother_fullname',
            'educations' => [
                '*' => [
                    'id',
                    'control_no',
                    'education',
                    'school',
                    'degree',
                    'graduated',
                ],
            ],
            'civil_services' => [
                '*' => [
                    'id',
                    'control_no',
                    'civil_serve',
                ],
            ],
            'eligibilities' => [
                '*' => [
                    'id',
                    'control_no',
                    'civil_serve',
                    'eligibility',
                ],
            ],
            'trainings' => [
                '*' => [
                    'id',
                    'control_no',
                    'training',
                    'dates',
                    'date_from',
                    'date_to',
                ],
            ],
            'remarks' => [
                '*' => [
                    'id',
                    'control_no',
                    'remarks',
                    'rdate',
                ],
            ],
            'position',
            'office',
            'appointment_status',
            'service_record_summary',
            'government_record_summary',
        ]);

    $data = $response->json();

    expect($data['id'])->toBe($this->person->PMID)
        ->and($data['control_no'])->toBe('EMP-SHOW-001')
        ->and($data['profile_picture'])->toBe(Storage::disk('public')->url('pds-profile-photo/emp_show.jpg'))
        ->and($data['fullname'])->toBe('Juan P. Dela Cruz')
        ->and($data['sex'])->toBe('Male')
        ->and($data['civil_status'])->toBe('Single')
        ->and($data['blood_type'])->toBe('O+')
        ->and($data['birth_date'])->toBe('1990-05-15')
        ->and($data['birth_place'])->toBe('Tagum City')
        ->and($data['address'])->toBe('Mankilam, Tagum City')
        ->and($data['father_fullname'])->toBe('Pedro S. Dela Cruz')
        ->and($data['mother_fullname'])->toBe('Maria R. Dela Cruz')
        ->and($data['educations'][0]['education'])->toBe('College')
        ->and($data['civil_services'][0]['civil_serve'])->toBe('Career Service Professional')
        ->and($data['eligibilities'][0]['eligibility'])->toBe('Career Service Professional')
        ->and($data['trainings'][0]['training'])->toBe('Laravel Advanced')
        ->and($data['remarks'][0]['remarks'])->toBe('Commended for excellent service')
        ->and($data['position'])->toBe('Computer Programmer');
});

test('employee profile show returns null profile_picture when pics is null', function () {
    $personWithoutPic = PersonalInfo::factory()->create([
        'ControlNo' => 'EMP-SHOW-002',
        'Pics' => null,
    ]);

    $response = $this->getJson("/api/employee-profile/{$personWithoutPic->PMID}");

    $response->assertOk();
    expect($response->json('profile_picture'))->toBeNull();
});
