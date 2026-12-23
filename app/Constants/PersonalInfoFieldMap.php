<?php

namespace App\Constants;

final class PersonalInfoFieldMap
{
    /**
     * Scalar xPersonal fields map (request key => DB column).
     */
    public const PERSONAL_INFO_MAP = [
        'surname' => 'Surname',
        'firstname' => 'Firstname',
        'middlename' => 'MIddlename',
        'sex' => 'Sex',
        'civil_status' => 'CivilStatus',
        'maidenname' => 'MaidenName',
        'spouse_surname' => 'SpouseName',
        'spouse_occupation' => 'Occupation',
        'tin_no' => 'TINNo',
        'gsis_no' => 'GSISNo',
        'pagibig_no' => 'PAGIBIGNo',
        'sss_no' => 'SSSNo',
        'phealth_no' => 'PHEALTHNo',
        'citizenship' => 'Citizenship',
        'religion' => 'Religion',
        'birthdate' => 'BirthDate',
        'birth_place' => 'BirthPlace',
        'heights' => 'Heights',
        'weights' => 'Weights',
        'blood_type' => 'BloodType',
        'address' => 'Address',
        'tel_no' => 'TelNo',
        'father_name' => 'FatherName',
        'father_birth' => 'FatherBirth',
        'mother_name' => 'MotherName',
        'mother_birth' => 'MotherBirth',
        'skills' => 'Skills',
        'qualifications' => 'Qualifications',
        'q1' => 'Q1',
        'r1' => 'R1',
        'q11' => 'Q11',
        'r11' => 'R11',
        'q2' => 'Q2',
        'r2' => 'R2',
        'q22' => 'Q22',
        'q3' => 'Q3',
        'r3' => 'R3',
        'q4' => 'Q4',
        'r4' => 'R4',
        'q5' => 'Q5',
        'r5' => 'R5',
        'q6' => 'Q6',
        'r6' => 'R6',
        'q7' => 'Q7',
        'r7' => 'R7',
        'tax' => 'Tax',
        'issued_at' => 'IssuedAt',
        'issued_on' => 'IssuedOn',
        'date_accomplished' => 'DateAccom',
        'profile_pic' => 'Pics',
    ];

    /**
     * xPersonalAddt fields map (request key => DB column).
     */
    public const PERSONAL_ADDT_MAP = [
        'email_add' => 'EmailAdd',
        'mobile_no' => 'CellphoneNo',
        'spouse_firstname' => 'SpouseFirstname',
        'spouse_middlename' => 'SpouseMiddlename',
        'spouse_employer' => 'SpouseEmployer',
        'spouse_employer_address' => 'SpouseEmpAddress',
        'spouse_telephone_no' => 'SpouseEmpTel',
        'father_firstname' => 'FatherFirstname',
        'father_middlename' => 'FatherMiddlename',
        'mother_firstname' => 'MotherFirstname',
        'mother_middlename' => 'MotherMiddlename',
        'ip' => 'IP',
        'ipr' => 'IPR',
        'pwd' => 'PWD',
        'pwdr' => 'PWDR',
        'solo_p' => 'SoloP',
        'solo_pr' => 'SoloPR',
        'rhouse' => 'Rhouse',
        'rstreet' => 'Rstreet',
        'rsubdivision' => 'Rsubdivision',
        'rbarangay' => 'Rbarangay',
        'rcity' => 'Rcity',
        'rprovince' => 'Rprovince',
        'rregion' => 'Rregion',
        'rzip' => 'Rzip',
        'phouse' => 'Phouse',
        'pstreet' => 'Pstreet',
        'psubdivision' => 'Psubdivision',
        'pbarangay' => 'Pbarangay',
        'pcity' => 'Pcity',
        'pprovince' => 'Pprovince',
        'pregion' => 'Pregion',
        'pzip' => 'Pzip',
        'local' => 'local',
        'localdetails' => 'localdetails',
        'country' => 'country',
        'countrydetails' => 'countrydetails',
        'date_filed' => 'datefiled',
        'gender' => 'gender',
        'citizenship_status' => 'citizenshipStatus',
        'birth_country' => 'birthcountry',
        'philsys_no' => 'PhilSysNo',
        'pwd_id' => 'pwd_id',
    ];

    /**
     * xPWD fields map (request key => DB column).
     */
    public const PWD_MAP = [
        'chronic' => 'chronic',
        'psychosocial' => 'Psychosocial',
        'orthopedic' => 'Orthopedic',
        'communication' => 'Communication',
        'learning' => 'Learning',
        'mental' => 'Mental',
        'visual' => 'Visual',
    ];

    /**
     * HasMany relations configuration, mapping keys, primary keys, and relation method names.
     *
     * @var array<string, array{relation: string, pk: string, fields: array<string, string>}>
     */
    public const HAS_MANY_MAP = [
        'children' => [
            'relation' => 'children',
            'pk' => 'id',
            'pk_in_db' => 'PMID',
            'fields' => [
                'child_name' => 'ChildName',
                'birthdate' => 'BirthDate',
            ],
        ],
        'education' => [
            'relation' => 'educations',
            'pk' => 'id',
            'pk_in_db' => 'PMID',
            'fields' => [
                'education' => 'Education',
                'school' => 'School',
                'code' => 'Codes',
                'degree' => 'Degree',
                'num_units' => 'NumUnits',
                'year_level' => 'YearLevel',
                'date_attended' => 'DateAttend',
                'honors' => 'Honors',
                'graduated' => 'Graduated',
                'orders' => 'Orders',
            ],
        ],
        'civil_service' => [
            'relation' => 'civilServices',
            'pk' => 'id',
            'pk_in_db' => 'PMID',
            'fields' => [
                'code' => 'Codes',
                'service' => 'CivilServe',
                'dates' => 'Dates',
                'rates' => 'Rates',
                'place' => 'Place',
                'license_no' => 'LNumber',
                'license_date' => 'LDate',
            ],
        ],
        'experience' => [
            'relation' => 'workExperiences',
            'pk' => 'id',
            'pk_in_db' => 'ID',
            'fields' => [
                'date_from' => 'WFrom',
                'date_to' => 'WTo',
                'position' => 'WPosition',
                'company' => 'WCompany',
                'salary' => 'WSalary',
                'grade' => 'WGrade',
                'status' => 'Status',
                'is_government' => 'WGov',
            ],
        ],
        'ngo' => [
            'relation' => 'ngos',
            'pk' => 'id',
            'pk_in_db' => 'ID',
            'fields' => [
                'org_name' => 'OrgName',
                'date_from' => 'DateFrom',
                'date_to' => 'DateTo',
                'no_hours' => 'NoHours',
                'org_position' => 'OrgPosition',
            ],
        ],
        'non_academic' => [
            'relation' => 'nonAcademics',
            'pk' => 'id',
            'pk_in_db' => 'ID',
            'fields' => [
                'non_academic_name' => 'NonAcademic',
            ],
        ],
        'organization' => [
            'relation' => 'organizations',
            'pk' => 'id',
            'pk_in_db' => 'ID',
            'fields' => [
                'org_name' => 'Organization',
            ],
        ],
        'references' => [
            'relation' => 'references',
            'pk' => 'pmid',
            'pk_in_db' => 'PMID',
            'fields' => [
                'name' => 'Names',
                'address' => 'Address',
                'tel_no' => 'TelNo',
            ],
        ],
        'skills' => [
            'relation' => 'skills',
            'pk' => 'id',
            'pk_in_db' => 'ID',
            'fields' => [
                'skill_name' => 'Skills',
            ],
        ],
        'trainings' => [
            'relation' => 'trainings',
            'pk' => 'pmid',
            'pk_in_db' => 'PMID',
            'fields' => [
                'training_name' => 'Training',
                'dates' => 'Dates',
                'num_hours' => 'NumHours',
                'conductor' => 'Conductor',
                'date_from' => 'DateFrom',
                'date_to' => 'DateTo',
                'type' => 'type',
            ],
        ],
    ];
}
