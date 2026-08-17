<?php

namespace App\Mappers;

use App\Enums\ApprovalStatus;

// * used to map keys from snake_case to prod DB column names

class PersonalInfoMapper
{
    public function mapPersonalInfo(array $data, string $controlNo): array
    {
        return [
            'ControlNo' => $controlNo,
            'Surname' => $data['surname'],
            'Firstname' => $data['firstname'],
            'Middlename' => $data['middlename'] ?? null,
            'Sex' => $data['sex'],
            'CivilStatus' => $data['civil_status'],
            'MaidenName' => $data['maidenname'] ?? null,
            'SpouseName' => $data['spouse_name'] ?? null,
            'Occupation' => $data['occupation'] ?? null,

            'TINNo' => $data['tin_no'] ?? null,
            'GSISNo' => $data['gsis_no'] ?? null,
            'PAGIBIGNo' => $data['pagibig_no'] ?? null,
            'SSSNo' => $data['sss_no'] ?? null,
            'PHEALTHNo' => $data['phealth_no'] ?? null,

            'Citizenship' => $data['citizenship'] ?? null,
            'Religion' => $data['religion'] ?? null,
            'BirthDate' => $data['birthdate'],
            'BirthPlace' => $data['birth_place'] ?? null,
            'Heights' => $data['heights'] ?? null,
            'Weights' => $data['weights'] ?? null,
            'BloodType' => $data['blood_type'] ?? null,

            'Address' => $data['address'] ?? null,
            'TelNo' => $data['tel_no'] ?? null,

            'FatherName' => $data['father_name'] ?? null,
            'FatherBirth' => $data['father_birth'] ?? null,
            'MotherName' => $data['mother_name'] ?? null,
            'MotherBirth' => $data['mother_birth'] ?? null,

            'Skills' => $data['skills'] ?? null,
            'Qualifications' => $data['qualifications'] ?? null,

            'Q1' => $data['q1'] ?? null,
            'R1' => $data['r1'] ?? null,
            'Q11' => $data['q11'] ?? null,
            'R11' => $data['r11'] ?? null,

            'Q2' => $data['q2'] ?? null,
            'R2' => $data['r2'] ?? null,
            'Q22' => $data['q22'] ?? null,

            'Q3' => $data['q3'] ?? null,
            'R3' => $data['r3'] ?? null,

            'Q4' => $data['q4'] ?? null,
            'R4' => $data['r4'] ?? null,

            'Q5' => $data['q5'] ?? null,
            'R5' => $data['r5'] ?? null,

            'Q6' => $data['q6'] ?? null,
            'R6' => $data['r6'] ?? null,

            'Q7' => $data['q7'] ?? null,
            'R7' => $data['r7'] ?? null,

            'Tax' => $data['tax'] ?? null,
            'IssuedAt' => $data['issued_at'] ?? null,
            'IssuedOn' => $data['issued_on'] ?? null,
            'DateAccom' => $data['date_accomplished'] ?? null,
            'Pics' => $data['profile_pic'] ?? null,
        ];
    }

    public function relatedData(array $data): array
    {
        return [
            'personal_addt' => ! empty($data['personal_addt'])
                ? $this->personalAdditional($data['personal_addt'])
                : null,

            'children' => ! empty($data['children'])
                ? $this->children($data['children'])
                : [],

            'education' => ! empty($data['education'])
                ? $this->education($data['education'])
                : [],

            'civil_service' => ! empty($data['civil_service'])
                ? $this->civilServices($data['civil_service'])
                : [],

            'experience' => ! empty($data['experience'])
                ? $this->experiences($data['experience'])
                : [],

            'ngo' => ! empty($data['ngo'])
                ? $this->ngos($data['ngo'])
                : [],

            'non_academic' => ! empty($data['non_academic'])
                ? $this->nonAcademics($data['non_academic'])
                : [],

            'organization' => ! empty($data['organization'])
                ? $this->organizations($data['organization'])
                : [],

            'personal_diversity' => ! empty($data['personal_diversity'])
                ? $this->diversity($data['personal_diversity'])
                : null,

            'references' => ! empty($data['references'])
                ? $this->references($data['references'])
                : [],

            'skills' => ! empty($data['skills_list'])
                ? $this->skills($data['skills_list'])
                : [],

            'trainings' => ! empty($data['trainings'])
                ? $this->trainings($data['trainings'])
                : [],
        ];
    }

    public function personalAdditional(array $data): array
    {
        return [
            'EmailAdd' => $data['email_add'] ?? null,
            'CellphoneNo' => $data['mobile_no'] ?? null,
            'SpouseFirstname' => $data['spouse_firstname'] ?? null,
            'SpouseMiddlename' => $data['spouse_middlename'] ?? null,
            'SpouseEmployer' => $data['spouse_employer'] ?? null,
            'SpouseEmpAddress' => $data['spouse_employer_address'] ?? null,
            'SpouseEmpTel' => $data['spouse_telephone_no'] ?? null,
            'FatherFirstname' => $data['father_firstname'] ?? null,
            'FatherMiddlename' => $data['father_middlename'] ?? null,
            'MotherFirstname' => $data['mother_firstname'] ?? null,
            'MotherMiddlename' => $data['mother_middlename'] ?? null,
            'IP' => $data['ip'] ?? null,
            'IPR' => $data['ipr'] ?? null,
            'PWD' => $data['pwd'] ?? null,
            'PWDR' => $data['pwdr'] ?? null,
            'SoloP' => $data['solo_p'] ?? null,
            'SoloPR' => $data['solo_pr'] ?? null,
            'Rhouse' => $data['rhouse'] ?? null,
            'Rstreet' => $data['rstreet'] ?? null,
            'Rsubdivision' => $data['rsubdivision'] ?? null,
            'Rbarangay' => $data['rbarangay'] ?? null,
            'Rcity' => $data['rcity'] ?? null,
            'Rprovince' => $data['rprovince'] ?? null,
            'Rzip' => $data['rzip'] ?? null,
            'Phouse' => $data['phouse'] ?? null,
            'Pstreet' => $data['pstreet'] ?? null,
            'Psubdivision' => $data['psubdivision'] ?? null,
            'Pbarangay' => $data['pbarangay'] ?? null,
            'Pcity' => $data['pcity'] ?? null,
            'Pprovince' => $data['pprovince'] ?? null,
            'Pregion' => $data['pregion'] ?? null,
            'Pzip' => $data['pzip'] ?? null,
            'local' => $data['local'] ?? null,
            'localdetails' => $data['localdetails'] ?? null,
            'country' => $data['country'] ?? null,
            'countrydetails' => $data['countrydetails'] ?? null,
            'datefiled' => $data['date_filed'] ?? null,
            'gender' => $data['gender'] ?? null,
            'citizenshipStatus' => $data['citizenship_status'] ?? null,
            'birthcountry' => $data['birth_country'] ?? null,
        ];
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
            fn (array $item): bool => ! in_array(strtolower($item['field']), $excluded, true)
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
        return [
            // xPersonal
            'surname' => ['col' => 'Surname', 'label' => 'Surname'],
            'firstname' => ['col' => 'Firstname', 'label' => 'First Name'],
            'middlename' => ['col' => 'Middlename', 'label' => 'Middle Name'],
            'sex' => ['col' => 'Sex', 'label' => 'Sex'],
            'civil_status' => ['col' => 'CivilStatus', 'label' => 'Civil Status'],
            'maidenname' => ['col' => 'MaidenName', 'label' => 'Maiden Name'],
            'spouse_name' => ['col' => 'SpouseName', 'label' => 'Spouse Name'],
            'occupation' => ['col' => 'Occupation', 'label' => 'Occupation'],
            'tin_no' => ['col' => 'TINNo', 'label' => 'TIN No.'],
            'gsis_no' => ['col' => 'GSISNo', 'label' => 'GSIS No.'],
            'pagibig_no' => ['col' => 'PAGIBIGNo', 'label' => 'PAG-IBIG No.'],
            'sss_no' => ['col' => 'SSSNo', 'label' => 'SSS No.'],
            'phealth_no' => ['col' => 'PHEALTHNo', 'label' => 'PhilHealth No.'],
            'citizenship' => ['col' => 'Citizenship', 'label' => 'Citizenship'],
            'religion' => ['col' => 'Religion', 'label' => 'Religion'],
            'birthdate' => ['col' => 'BirthDate', 'label' => 'Birth Date'],
            'birth_place' => ['col' => 'BirthPlace', 'label' => 'Birth Place'],
            'heights' => ['col' => 'Heights', 'label' => 'Height'],
            'weights' => ['col' => 'Weights', 'label' => 'Weight'],
            'blood_type' => ['col' => 'BloodType', 'label' => 'Blood Type'],
            'address' => ['col' => 'Address', 'label' => 'Address'],
            'tel_no' => ['col' => 'TelNo', 'label' => 'Telephone No.'],
            'father_name' => ['col' => 'FatherName', 'label' => 'Father Name'],
            'father_birth' => ['col' => 'FatherBirth', 'label' => 'Father Birth Date'],
            'mother_name' => ['col' => 'MotherName', 'label' => 'Mother Name'],
            'mother_birth' => ['col' => 'MotherBirth', 'label' => 'Mother Birth Date'],
            'skills' => ['col' => 'Skills', 'label' => 'Skills'],
            'qualifications' => ['col' => 'Qualifications', 'label' => 'Qualifications'],
            'q1' => ['col' => 'Q1', 'label' => 'Question 1'],
            'r1' => ['col' => 'R1', 'label' => 'Response 1'],
            'q11' => ['col' => 'Q11', 'label' => 'Question 11'],
            'r11' => ['col' => 'R11', 'label' => 'Response 11'],
            'q2' => ['col' => 'Q2', 'label' => 'Question 2'],
            'r2' => ['col' => 'R2', 'label' => 'Response 2'],
            'q22' => ['col' => 'Q22', 'label' => 'Question 22'],
            'q3' => ['col' => 'Q3', 'label' => 'Question 3'],
            'r3' => ['col' => 'R3', 'label' => 'Response 3'],
            'q4' => ['col' => 'Q4', 'label' => 'Question 4'],
            'r4' => ['col' => 'R4', 'label' => 'Response 4'],
            'q5' => ['col' => 'Q5', 'label' => 'Question 5'],
            'r5' => ['col' => 'R5', 'label' => 'Response 5'],
            'q6' => ['col' => 'Q6', 'label' => 'Question 6'],
            'r6' => ['col' => 'R6', 'label' => 'Response 6'],
            'q7' => ['col' => 'Q7', 'label' => 'Question 7'],
            'r7' => ['col' => 'R7', 'label' => 'Response 7'],
            'tax' => ['col' => 'Tax', 'label' => 'Tax'],
            'issued_at' => ['col' => 'IssuedAt', 'label' => 'Issued At'],
            'issued_on' => ['col' => 'IssuedOn', 'label' => 'Issued On'],
            'date_accomplished' => ['col' => 'DateAccom', 'label' => 'Date Accomplished'],
            'profile_pic' => ['col' => 'Pics', 'label' => 'Profile Picture'],

            // xPersonalAddt
            'email_add' => ['col' => 'EmailAdd', 'label' => 'Email Address'],
            'mobile_no' => ['col' => 'CellphoneNo', 'label' => 'Mobile No.'],
            'spouse_firstname' => ['col' => 'SpouseFirstname', 'label' => 'Spouse First Name'],
            'spouse_middlename' => ['col' => 'SpouseMiddlename', 'label' => 'Spouse Middle Name'],
            'spouse_employer' => ['col' => 'SpouseEmployer', 'label' => 'Spouse Employer'],
            'spouse_employer_address' => ['col' => 'SpouseEmpAddress', 'label' => 'Spouse Employer Address'],
            'spouse_telephone_no' => ['col' => 'SpouseEmpTel', 'label' => 'Spouse Employer Tel'],
            'father_firstname' => ['col' => 'FatherFirstname', 'label' => 'Father First Name'],
            'father_middlename' => ['col' => 'FatherMiddlename', 'label' => 'Father Middle Name'],
            'mother_firstname' => ['col' => 'MotherFirstname', 'label' => 'Mother First Name'],
            'mother_middlename' => ['col' => 'MotherMiddlename', 'label' => 'Mother Middle Name'],
            'ip' => ['col' => 'IP', 'label' => 'Indigenous People'],
            'ipr' => ['col' => 'IPR', 'label' => 'Indigenous People Details'],
            'pwd' => ['col' => 'PWD', 'label' => 'Person With Disability'],
            'pwdr' => ['col' => 'PWDR', 'label' => 'PWD Details'],
            'solo_p' => ['col' => 'SoloP', 'label' => 'Solo Parent'],
            'solo_pr' => ['col' => 'SoloPR', 'label' => 'Solo Parent Details'],
            'rhouse' => ['col' => 'Rhouse', 'label' => 'Residential House No.'],
            'rstreet' => ['col' => 'Rstreet', 'label' => 'Residential Street'],
            'rsubdivision' => ['col' => 'Rsubdivision', 'label' => 'Residential Subdivision'],
            'rbarangay' => ['col' => 'Rbarangay', 'label' => 'Residential Barangay'],
            'rcity' => ['col' => 'Rcity', 'label' => 'Residential City'],
            'rprovince' => ['col' => 'Rprovince', 'label' => 'Residential Province'],
            'rzip' => ['col' => 'Rzip', 'label' => 'Residential Zip Code'],
            'phouse' => ['col' => 'Phouse', 'label' => 'Permanent House No.'],
            'pstreet' => ['col' => 'Pstreet', 'label' => 'Permanent Street'],
            'psubdivision' => ['col' => 'Psubdivision', 'label' => 'Permanent Subdivision'],
            'pbarangay' => ['col' => 'Pbarangay', 'label' => 'Permanent Barangay'],
            'pcity' => ['col' => 'Pcity', 'label' => 'Permanent City'],
            'pprovince' => ['col' => 'Pprovince', 'label' => 'Permanent Province'],
            'pregion' => ['col' => 'Pregion', 'label' => 'Permanent Region'],
            'pzip' => ['col' => 'Pzip', 'label' => 'Permanent Zip Code'],
            'local' => ['col' => 'local', 'label' => 'Dual Citizenship Local'],
            'localdetails' => ['col' => 'localdetails', 'label' => 'Dual Citizenship Local Details'],
            'country' => ['col' => 'country', 'label' => 'Dual Citizenship Country'],
            'countrydetails' => ['col' => 'countrydetails', 'label' => 'Dual Citizenship Country Details'],
            'date_filed' => ['col' => 'datefiled', 'label' => 'Date Filed'],
            'gender' => ['col' => 'gender', 'label' => 'Gender'],
            'citizenship_status' => ['col' => 'citizenshipStatus', 'label' => 'Citizenship Status'],
            'birth_country' => ['col' => 'birthcountry', 'label' => 'Birth Country'],
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getNormalizedFields(): array
    {
        return array_keys($this->getFieldMapping());
    }

    private function children(array $items): array
    {
        return array_map(
            fn (array $item): array => [
                'ChildName' => $item['child_name'],
                'BirthDate' => $item['birthdate'],
            ],
            $items
        );
    }

    private function education(array $items): array
    {
        return array_map(
            fn (array $item): array => [
                'School' => $item['school'],
                'Codes' => $item['codes'] ?? null,
                'Degree' => $item['degree'] ?? null,
                'NumUnits' => $item['num_units'] ?? null,
                'YearLevel' => $item['year_level'] ?? null,
                'DateAttend' => $item['date_attended'] ?? null,
                'Honors' => $item['honors'] ?? null,
                'Graduated' => $item['graduated'] ?? null,
                'Orders' => $item['orders'] ?? null,
            ],
            $items
        );
    }

    private function civilServices(array $items): array
    {
        return array_map(
            fn (array $item): array => [
                'Codes' => $item['codes'] ?? null,
                'CivilServe' => $item['service'],
                'Dates' => $item['dates'] ?? null,
                'Rates' => $item['rates'] ?? null,
                'Place' => $item['place'] ?? null,
                'LNumber' => $item['license_no'] ?? null,
                'LDate' => $item['license_date'] ?? null,
            ],
            $items
        );
    }

    private function experiences(array $items): array
    {
        return array_map(
            fn (array $item): array => [
                'WFrom' => $item['date_from'] ?? null,
                'WTo' => $item['date_to'] ?? null,
                'WPosition' => $item['position'],
                'WCompany' => $item['company'],
                'WSalary' => $item['salary'] ?? null,
                'WGrade' => $item['grade'] ?? null,
                'Status' => $item['status'] ?? null,
                'WGov' => $item['is_government'] ?? null,
            ],
            $items
        );
    }

    private function ngos(array $items): array
    {
        return array_map(
            fn (array $item): array => [
                'OrgName' => $item['org_name'],
                'DateFrom' => $item['date_from'] ?? null,
                'DateTo' => $item['date_to'] ?? null,
                'NoHours' => $item['no_hours'] ?? null,
                'OrgPosition' => $item['org_position'] ?? null,
            ],
            $items
        );
    }

    private function nonAcademics(array $items): array
    {
        return array_map(
            fn (array $item): array => [
                'NonAcademic' => $item['non_academic_name'],
            ],
            $items
        );
    }

    private function organizations(array $items): array
    {
        return array_map(
            fn (array $item): array => [
                'Organization' => $item['org_name'],
            ],
            $items
        );
    }

    private function diversity(array $data): array
    {
        return [
            'Religion' => $data['religion'] ?? null,
            'ethnicity' => $data['ethnicity'] ?? null,
            'indigenousGroup' => $data['indigenous_group'] ?? null,
            'PWD' => $data['pwd'] ?? null,
            'SoloParent' => $data['solo_parent'] ?? null,
        ];
    }

    private function references(array $items): array
    {
        return array_map(
            fn (array $item): array => [
                'Names' => $item['name'],
                'Address' => $item['address'] ?? null,
                'TelNo' => $item['tel_no'] ?? null,
            ],
            $items
        );
    }

    private function skills(array $items): array
    {
        return array_map(
            fn (array $item): array => [
                'Skills' => $item['skill_name'],
            ],
            $items
        );
    }

    private function trainings(array $items): array
    {
        return array_map(
            fn (array $item): array => [
                'Training' => $item['training_name'],
                'Dates' => $item['dates'] ?? null,
                'NumHours' => $item['num_hours'] ?? null,
                'Conductor' => $item['conductor'] ?? null,
                'DateFrom' => $item['date_from'] ?? null,
                'DateTo' => $item['date_to'] ?? null,
                'type' => $item['type'] ?? null,
            ],
            $items
        );
    }
}
