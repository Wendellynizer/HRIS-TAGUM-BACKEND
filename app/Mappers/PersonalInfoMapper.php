<?php

namespace App\Mappers;

use App\Enums\ApprovalStatus;

class PersonalInfoMapper
{

    private const PERSONAL_INFO_MAP = [
        'surname' => 'Surname',
        'firstname' => 'Firstname',
        'middlename' => 'Middlename',
        'sex' => 'Sex',
        'civil_status' => 'CivilStatus',
        'maidenname' => 'MaidenName',
        'spouse_name' => 'SpouseName',
        'occupation' => 'Occupation',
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


    private const PERSONAL_ADDT_MAP = [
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
    ];


    private const PERSONAL_DIVERSITY_MAP = [
        'religion' => 'Religion',
        'ethnicity' => 'ethnicity',
        'indigenous_group' => 'indigenousGroup',
        'pwd' => 'PWD',
        'solo_parent' => 'SoloParent',
    ];

    /**
     * @var array<string, array{pk: string, fields: array<string, string>}>
     */
    private const HAS_MANY_CONFIG = [
        'children' => [
            'pk' => 'pmid',
            'fields' => [
                'child_name' => 'ChildName',
                'birthdate' => 'BirthDate',
            ],
        ],
        'education' => [
            'pk' => 'pmid',
            'fields' => [
                'school' => 'School',
                'codes' => 'Codes',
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
            'pk' => 'pmid',
            'fields' => [
                'codes' => 'Codes',
                'service' => 'CivilServe',
                'dates' => 'Dates',
                'rates' => 'Rates',
                'place' => 'Place',
                'license_no' => 'LNumber',
                'license_date' => 'LDate',
            ],
        ],
        'experience' => [
            'pk' => 'id',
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
            'pk' => 'id',
            'fields' => [
                'org_name' => 'OrgName',
                'date_from' => 'DateFrom',
                'date_to' => 'DateTo',
                'no_hours' => 'NoHours',
                'org_position' => 'OrgPosition',
            ],
        ],
        'non_academic' => [
            'pk' => 'id',
            'fields' => [
                'non_academic_name' => 'NonAcademic',
            ],
        ],
        'organization' => [
            'pk' => 'id',
            'fields' => [
                'org_name' => 'Organization',
            ],
        ],
        'references' => [
            'pk' => 'pmid',
            'fields' => [
                'name' => 'Names',
                'address' => 'Address',
                'tel_no' => 'TelNo',
            ],
        ],
        'skills' => [
            'pk' => 'id',
            'fields' => [
                'skill_name' => 'Skills',
            ],
        ],
        'trainings' => [
            'pk' => 'pmid',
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

    /**
     * Map scalar personal info fields for store.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function mapPersonalInfo(array $data, string $controlNo): array
    {
        $mapped = $this->mapFields($data, self::PERSONAL_INFO_MAP);
        $mapped['ControlNo'] = $controlNo;

        return $mapped;
    }

    /**
     * Map scalar personal info fields for update (ignores nulls and unpassed keys).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function mapPersonalInfoForUpdate(array $data): array
    {
        return $this->mapFieldsForUpdate($data, self::PERSONAL_INFO_MAP);
    }

    /**
     * Map related data for store.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function relatedData(array $data): array
    {
        return [
            'personal_addt' => ! empty($data['personal_addt'])
                ? $this->mapFields($data['personal_addt'], self::PERSONAL_ADDT_MAP)
                : [],
            'children' => ! empty($data['children'])
                ? $this->mapList($data['children'], self::HAS_MANY_CONFIG['children']['fields'])
                : [],
            'education' => ! empty($data['education'])
                ? $this->mapList($data['education'], self::HAS_MANY_CONFIG['education']['fields'])
                : [],
            'civil_service' => ! empty($data['civil_service'])
                ? $this->mapList($data['civil_service'], self::HAS_MANY_CONFIG['civil_service']['fields'])
                : [],
            'experience' => ! empty($data['experience'])
                ? $this->mapList($data['experience'], self::HAS_MANY_CONFIG['experience']['fields'])
                : [],
            'ngo' => ! empty($data['ngo'])
                ? $this->mapList($data['ngo'], self::HAS_MANY_CONFIG['ngo']['fields'])
                : [],
            'non_academic' => ! empty($data['non_academic'])
                ? $this->mapList($data['non_academic'], self::HAS_MANY_CONFIG['non_academic']['fields'])
                : [],
            'organization' => ! empty($data['organization'])
                ? $this->mapList($data['organization'], self::HAS_MANY_CONFIG['organization']['fields'])
                : [],
            'personal_diversity' => ! empty($data['personal_diversity'])
                ? $this->mapFields($data['personal_diversity'], self::PERSONAL_DIVERSITY_MAP)
                : [],
            'references' => ! empty($data['references'])
                ? $this->mapList($data['references'], self::HAS_MANY_CONFIG['references']['fields'])
                : [],
            'skills' => ! empty($data['skills_list'])
                ? $this->mapList($data['skills_list'], self::HAS_MANY_CONFIG['skills']['fields'])
                : (! empty($data['skills']) ? $this->mapList($data['skills'], self::HAS_MANY_CONFIG['skills']['fields']) : []),
            'trainings' => ! empty($data['trainings'])
                ? $this->mapList($data['trainings'], self::HAS_MANY_CONFIG['trainings']['fields'])
                : [],
        ];
    }

    /**
     * Map all related data for update (HasOne and HasMany).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function relatedDataForUpdate(array $data): array
    {
        $result = [];

        if (array_key_exists('personal_addt', $data) && is_array($data['personal_addt'])) {
            $result['personal_addt'] = $this->mapFieldsForUpdate($data['personal_addt'], self::PERSONAL_ADDT_MAP);
        }

        if (array_key_exists('personal_diversity', $data) && is_array($data['personal_diversity'])) {
            $result['personal_diversity'] = $this->mapFieldsForUpdate($data['personal_diversity'], self::PERSONAL_DIVERSITY_MAP);
        }

        foreach (self::HAS_MANY_CONFIG as $relationKey => $config) {
            $inputKey = $relationKey === 'skills' && array_key_exists('skills_list', $data) ? 'skills_list' : $relationKey;

            if (array_key_exists($inputKey, $data) && is_array($data[$inputKey])) {
                $result[$relationKey] = $this->mapHasManyForUpdate($data[$inputKey], $config['pk'], $config['fields']);
            }
        }

        return $result;
    }

    /**
     * Map input keys to database column names for store.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $fieldMap
     * @return array<string, mixed>
     */
    public function mapFields(array $data, array $fieldMap): array
    {
        $mapped = [];
        foreach ($fieldMap as $requestKey => $dbColumn) {
            if (array_key_exists($requestKey, $data)) {
                $mapped[$dbColumn] = $data[$requestKey];
            }
        }

        return $mapped;
    }

    /**
     * Map input keys to database column names for update (ignores nulls and missing keys).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $fieldMap
     * @return array<string, mixed>
     */
    public function mapFieldsForUpdate(array $data, array $fieldMap): array
    {
        $mapped = [];
        foreach ($fieldMap as $requestKey => $dbColumn) {
            if (array_key_exists($requestKey, $data) && $data[$requestKey] !== null) {
                $mapped[$dbColumn] = $data[$requestKey];
            }
        }

        return $mapped;
    }

    /**
     * Map a list of associative arrays for store.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, string>  $fieldMap
     * @return array<int, array<string, mixed>>
     */
    private function mapList(array $items, array $fieldMap): array
    {
        return array_map(
            fn(array $item): array => $this->mapFields($item, $fieldMap),
            $items
        );
    }

    /**
     * Map created/updated/deleted HasMany payload structure for update.
     *
     * @param  array{created?: array<int, array<string, mixed>>, updated?: array<int, array<string, mixed>>, deleted?: array<int, string|int>}  $data
     * @param  array<string, string>  $fieldMap
     * @return array{created: array<int, array<string, mixed>>, updated: array<int, array{id: string|int, data: array<string, mixed>}>, deleted: array<int, string|int>}
     */
    private function mapHasManyForUpdate(array $data, string $pkKey, array $fieldMap): array
    {
        $result = [
            'created' => [],
            'updated' => [],
            'deleted' => $data['deleted'] ?? [],
        ];

        if (! empty($data['created'])) {
            $result['created'] = array_map(
                fn(array $item): array => $this->mapFields($item, $fieldMap),
                $data['created']
            );
        }

        if (! empty($data['updated'])) {
            $result['updated'] = array_values(array_filter(array_map(
                function (array $item) use ($pkKey, $fieldMap): ?array {
                    $id = $item[$pkKey] ?? $item['pmid'] ?? $item['id'] ?? null;
                    if (! $id) {
                        return null;
                    }

                    $mappedData = $this->mapFieldsForUpdate($item, $fieldMap);
                    if (empty($mappedData)) {
                        return null;
                    }

                    return [
                        'id' => $id,
                        'data' => $mappedData,
                    ];
                },
                $data['updated']
            )));
        }

        return $result;
    }

    /**
     * Map frontend update rows to tblPDSUpdates records.
     *
     * @param  array<int, array{control_no: string, field: string, label?: ?string, dfrom: ?string, dto: ?string, type: string}>  $data
     * @return array<int, array<string, mixed>>
     */
    public function mapPersonalInfoUpdates(array $data, string $sessionId): array
    {
        $fieldMapping = $this->getFieldMapping();
        $requestDate = now()->toDateString();
        $excluded = ['control_no', 'controlno', 'pmid', 'id'];

        $filtered = array_filter(
            $data,
            fn(array $item): bool => ! in_array(strtolower($item['field']), $excluded, true)
        );

        return array_values(array_map(
            function (array $item) use ($fieldMapping, $sessionId, $requestDate): array {
                $field = $item['field'];
                $meta = $fieldMapping[$field] ?? null;

                return [
                    'ControlNo' => $item['control_no'],
                    'type' => $item['type'],
                    'col' => $meta['col'] ?? $field,
                    'label' => ! empty($item['label']) ? $item['label'] : ($meta['label'] ?? $field),
                    'Dfrom' => $item['dfrom'] ?? null,
                    'Dto' => $item['dto'] ?? null,
                    'status' => ApprovalStatus::Pending->value,
                    'sessionID' => $sessionId,
                    'requestDate' => $requestDate,
                ];
            },
            $filtered
        ));
    }

    /**
     * @return array<string, array{col: string, label: string}>
     */
    public function getFieldMapping(): array
    {
        $fields = [];
        foreach (self::PERSONAL_INFO_MAP as $key => $col) {
            $fields[$key] = ['col' => $col, 'label' => ucwords(str_replace('_', ' ', $key))];
        }
        foreach (self::PERSONAL_ADDT_MAP as $key => $col) {
            $fields[$key] = ['col' => $col, 'label' => ucwords(str_replace('_', ' ', $key))];
        }

        return $fields;
    }

    /**
     * @return array<int, string>
     */
    public function getNormalizedFields(): array
    {
        return array_keys($this->getFieldMapping());
    }
}
