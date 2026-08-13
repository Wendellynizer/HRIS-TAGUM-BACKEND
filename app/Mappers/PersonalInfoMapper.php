<?php

namespace App\Mappers;

//* used to map keys from snake_case to prod DB column names

class PersonalInfoMapper
{
    public function personalInfo(array $data, string $controlNo): array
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

    private function personalAdditional(array $data): array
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