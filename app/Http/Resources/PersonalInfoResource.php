<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PersonalInfoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // xPersonal
            'control_no' => $this->ControlNo,
            'surname' => $this->Surname,
            'firstname' => $this->Firstname,
            'middlename' => $this->Middlename,
            'sex' => $this->Sex,
            'civil_status' => $this->CivilStatus,
            'maidenname' => $this->MaidenName,
            'spouse_name' => $this->SpouseName,
            'occupation' => $this->Occupation,
            'tin_no' => $this->TINNo,
            'gsis_no' => $this->GSISNo,
            'pagibig_no' => $this->PAGIBIGNo,
            'sss_no' => $this->SSSNo,
            'phealth_no' => $this->PHEALTHNo,
            'citizenship' => $this->Citizenship,
            'religion' => $this->Religion,
            'birthdate' => $this->BirthDate,
            'birth_place' => $this->BirthPlace,
            'heights' => $this->Heights,
            'weights' => $this->Weights,
            'blood_type' => $this->BloodType,
            'address' => $this->Address,
            'tel_no' => $this->TelNo,
            'father_name' => $this->FatherName,
            'father_birth' => $this->FatherBirth,
            'mother_name' => $this->MotherName,
            'mother_birth' => $this->MotherBirth,
            'skills' => $this->Skills,
            'qualifications' => $this->Qualifications,

            'q1' => $this->Q1,
            'q11' => $this->Q11,
            'q2' => $this->Q2,
            'q22' => $this->Q22,
            'q3' => $this->Q3,
            'q4' => $this->Q4,
            'q5' => $this->Q5,
            'q6' => $this->Q6,
            'q7' => $this->Q7,

            'r1' => $this->R1,
            'r11' => $this->R11,
            'r2' => $this->R2,
            'r3' => $this->R3,
            'r4' => $this->R4,
            'r5' => $this->R5,
            'r6' => $this->R6,
            'r7' => $this->R7,

            'tax' => $this->Tax,
            'issued_at' => $this->IssuedAt,
            'issued_on' => $this->IssuedOn,
            'date_accomplished' => $this->DateAccom,
            'profile_pic' => $this->Pics,

            // xPersonalAddt
            'personal_addt' => $this->whenLoaded(
                'personalInfoAddition',
                fn () => $this->personalInfoAddition
                    ? [
                        'email_add' => $this->personalInfoAddition->EmailAdd,
                        'mobile_no' => $this->personalInfoAddition->CellphoneNo,
                        'spouse_firstname' => $this->personalInfoAddition->SpouseFirstname,
                        'spouse_middlename' => $this->personalInfoAddition->SpouseMiddlename,
                        'spouse_employer' => $this->personalInfoAddition->SpouseEmployer,
                        'spouse_employer_address' => $this->personalInfoAddition->SpouseEmpAddress,
                        'spouse_telephone_no' => $this->personalInfoAddition->SpouseEmpTel,
                        'father_firstname' => $this->personalInfoAddition->FatherFirstname,
                        'father_middlename' => $this->personalInfoAddition->FatherMiddlename,
                        'mother_firstname' => $this->personalInfoAddition->MotherFirstname,
                        'mother_middlename' => $this->personalInfoAddition->MotherMiddlename,
                        'ip' => $this->personalInfoAddition->IP,
                        'ipr' => $this->personalInfoAddition->IPR,
                        'pwd' => $this->personalInfoAddition->PWD,
                        'pwdr' => $this->personalInfoAddition->PWDR,
                        'solo_p' => $this->personalInfoAddition->SoloP,
                        'solo_pr' => $this->personalInfoAddition->SoloPR,
                        'rhouse' => $this->personalInfoAddition->Rhouse,
                        'rstreet' => $this->personalInfoAddition->Rstreet,
                        'rsubdivision' => $this->personalInfoAddition->Rsubdivision,
                        'rbarangay' => $this->personalInfoAddition->Rbarangay,
                        'rcity' => $this->personalInfoAddition->Rcity,
                        'rprovince' => $this->personalInfoAddition->Rprovince,
                        'rzip' => $this->personalInfoAddition->Rzip,
                        'phouse' => $this->personalInfoAddition->Phouse,
                        'pstreet' => $this->personalInfoAddition->Pstreet,
                        'psubdivision' => $this->personalInfoAddition->Psubdivision,
                        'pbarangay' => $this->personalInfoAddition->Pbarangay,
                        'pcity' => $this->personalInfoAddition->Pcity,
                        'pprovince' => $this->personalInfoAddition->Pprovince,
                        'pregion' => $this->personalInfoAddition->Pregion,
                        'pzip' => $this->personalInfoAddition->Pzip,
                        'local' => $this->personalInfoAddition->local,
                        'localdetails' => $this->personalInfoAddition->localdetails,
                        'country' => $this->personalInfoAddition->country,
                        'countrydetails' => $this->personalInfoAddition->countrydetails,
                        'date_filed' => $this->personalInfoAddition->datefiled,
                        'gender' => $this->personalInfoAddition->gender,
                        'citizenship_status' => $this->personalInfoAddition->citizenshipStatus,
                        'birth_country' => $this->personalInfoAddition->birthcountry,
                    ]
                    : null
            ),

            // xChildren
            'children' => $this->whenLoaded(
                'children',
                fn () => $this->children->map(fn ($child) => [
                    'pmid' => $child->PMID,
                    'child_name' => $child->ChildName,
                    'birthdate' => $child->BirthDate,
                ])->values()
            ),

            // xEducation
            'education' => $this->whenLoaded(
                'educations',
                fn () => $this->educations->map(fn ($education) => [
                    'pmid' => $education->PMID,
                    'school' => $education->School,
                    'codes' => $education->Codes,
                    'degree' => $education->Degree,
                    'num_units' => $education->NumUnits,
                    'year_level' => $education->YearLevel,
                    'date_attended' => $education->DateAttend,
                    'honors' => $education->Honors,
                    'graduated' => $education->Graduated,
                    'orders' => $education->Orders,
                ])->values()
            ),

            // xCivilService
            'civil_service' => $this->whenLoaded(
                'civilServices',
                fn () => $this->civilServices->map(fn ($item) => [
                    'pmid' => $item->PMID,
                    'codes' => $item->Codes,
                    'service' => $item->CivilServe,
                    'dates' => $item->Dates,
                    'rates' => $item->Rates,
                    'place' => $item->Place,
                    'license_no' => $item->LNumber,
                    'license_date' => $item->LDate,
                ])->values()
            ),

            // xExperience
            'experience' => $this->whenLoaded(
                'workExperiences',
                fn () => $this->workExperiences->map(fn ($item) => [
                    'id' => $item->ID,
                    'date_from' => $item->WFrom,
                    'date_to' => $item->WTo,
                    'position' => $item->WPosition,
                    'company' => $item->WCompany,
                    'salary' => $item->WSalary,
                    'grade' => $item->WGrade,
                    'status' => $item->Status,
                    'is_government' => $item->WGov,
                ])->values()
            ),

            // xNGO
            'ngo' => $this->whenLoaded(
                'ngos',
                fn () => $this->ngos->map(fn ($item) => [
                    'id' => $item->ID,
                    'org_name' => $item->OrgName,
                    'date_from' => $item->DateFrom,
                    'date_to' => $item->DateTo,
                    'no_hours' => $item->NoHours,
                    'org_position' => $item->OrgPosition,
                ])->values()
            ),

            // xNonAcademic
            'non_academic' => $this->whenLoaded(
                'nonAcademics',
                fn () => $this->nonAcademics->map(fn ($item) => [
                    'id' => $item->ID,
                    'non_academic_name' => $item->NonAcademic,
                ])->values()
            ),

            // xOrganization
            'organization' => $this->whenLoaded(
                'organizations',
                fn () => $this->organizations->map(fn ($item) => [
                    'id' => $item->ID,
                    'org_name' => $item->Organization,
                ])->values()
            ),

            // xPersonalDiversity
            'personal_diversity' => $this->whenLoaded(
                'personalDiversity',
                fn () => $this->personalDiversity
                    ? [
                        'religion' => $this->personalDiversity->Religion,
                        'ethnicity' => $this->personalDiversity->ethnicity,
                        'indigenous_group' => $this->personalDiversity->indigenousGroup,
                        'pwd' => $this->personalDiversity->PWD,
                        'solo_parent' => $this->personalDiversity->SoloParent,
                    ]
                    : null
            ),

            // xReference
            'references' => $this->whenLoaded(
                'references',
                fn () => $this->references->map(fn ($item) => [
                    'pmid' => $item->PMID,
                    'name' => $item->Names,
                    'address' => $item->Address,
                    'tel_no' => $item->TelNo,
                ])->values()
            ),

            // xSkills
            'skills_list' => $this->whenLoaded(
                'skills',
                fn () => $this->skills->map(fn ($item) => [
                    'id' => $item->ID,
                    'skill_name' => $item->Skills,
                ])->values()
            ),

            // xTrainings
            'trainings' => $this->whenLoaded(
                'trainings',
                fn () => $this->trainings->map(fn ($item) => [
                    'pmid' => $item->PMID,
                    'training_name' => $item->Training,
                    'dates' => $item->Dates,
                    'num_hours' => $item->NumHours,
                    'conductor' => $item->Conductor,
                    'date_from' => $item->DateFrom,
                    'date_to' => $item->DateTo,
                    'type' => $item->type,
                ])->values()
            ),
        ];
    }
}
