<?php

namespace App\Http\Resources;

use App\Enums\CitizenshipStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PersonalInfoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // xPersonal
            'id' => $this->PMID,
            'control_no' => $this->ControlNo,
            'surname' => $this->Surname,
            'firstname' => $this->Firstname,
            'middlename' => $this->Middlename,
            'sex' => $this->Sex,
            'civil_status' => $this->CivilStatus,
            'maidenname' => $this->MaidenName,
            'spouse_surname' => $this->SpouseName,
            'spouse_name' => $this->SpouseName,
            'spouse_occupation' => $this->Occupation,
            'tin_no' => $this->TINNo,
            'gsis_no' => $this->GSISNo,
            'pagibig_no' => $this->PAGIBIGNo,
            'sss_no' => $this->SSSNo,
            'phealth_no' => $this->PHEALTHNo,
            'citizenship' => $this->Citizenship,
            'religion' => $this->Religion,
            'birthdate' => $this->BirthDate?->format('Y-m-d'),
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
            'profile_pic' => $this->Pics ? Storage::disk('public')->url($this->Pics) : null,
            // xPersonalAddt
            'personal_addt' => $this->whenLoaded(
                'personalInfoAdditional',
                fn () => $this->personalInfoAdditional
                    ? [
                        'email_add' => $this->personalInfoAdditional->EmailAdd,
                        'mobile_no' => $this->personalInfoAdditional->CellphoneNo,
                        'spouse_firstname' => $this->personalInfoAdditional->SpouseFirstname,
                        'spouse_middlename' => $this->personalInfoAdditional->SpouseMiddlename,
                        'spouse_employer' => $this->personalInfoAdditional->SpouseEmployer,
                        'spouse_employer_address' => $this->personalInfoAdditional->SpouseEmpAddress,
                        'spouse_telephone_no' => $this->personalInfoAdditional->SpouseEmpTel,
                        'father_firstname' => $this->personalInfoAdditional->FatherFirstname,
                        'father_middlename' => $this->personalInfoAdditional->FatherMiddlename,
                        'mother_firstname' => $this->personalInfoAdditional->MotherFirstname,
                        'mother_middlename' => $this->personalInfoAdditional->MotherMiddlename,
                        'ip' => $this->personalInfoAdditional->IP,
                        'ipr' => $this->personalInfoAdditional->IPR,
                        'pwd' => $this->personalInfoAdditional->PWD,
                        'pwdr' => $this->personalInfoAdditional->PWDR,
                        'solo_p' => $this->personalInfoAdditional->SoloP,
                        'solo_pr' => $this->personalInfoAdditional->SoloPR,
                        'rhouse' => $this->personalInfoAdditional->Rhouse,
                        'rstreet' => $this->personalInfoAdditional->Rstreet,
                        'rsubdivision' => $this->personalInfoAdditional->Rsubdivision,
                        'rbarangay' => $this->personalInfoAdditional->Rbarangay,
                        'rcity' => $this->personalInfoAdditional->Rcity,
                        'rprovince' => $this->personalInfoAdditional->Rprovince,
                        'rregion' => $this->personalInfoAdditional->Rregion,
                        'rzip' => $this->personalInfoAdditional->Rzip,
                        'phouse' => $this->personalInfoAdditional->Phouse,
                        'pstreet' => $this->personalInfoAdditional->Pstreet,
                        'psubdivision' => $this->personalInfoAdditional->Psubdivision,
                        'pbarangay' => $this->personalInfoAdditional->Pbarangay,
                        'pcity' => $this->personalInfoAdditional->Pcity,
                        'pprovince' => $this->personalInfoAdditional->Pprovince,
                        'pregion' => $this->personalInfoAdditional->Pregion,
                        'pzip' => $this->personalInfoAdditional->Pzip,
                        'local' => $this->personalInfoAdditional->local,
                        'localdetails' => $this->personalInfoAdditional->localdetails,
                        'country' => $this->personalInfoAdditional->country,
                        'countrydetails' => $this->personalInfoAdditional->countrydetails,
                        'date_filed' => $this->personalInfoAdditional->datefiled,
                        'gender' => $this->personalInfoAdditional->gender,
                        'citizenship_status' => CitizenshipStatus::tryFromValue($this->personalInfoAdditional->citizenshipStatus)?->value,
                        'birth_country' => $this->personalInfoAdditional->birthcountry,
                    ]
                    : null
            ),

            // xChildren
            'children' => $this->whenLoaded(
                'children',
                fn () => $this->children->map(fn ($child) => [
                    'id' => $child->PMID,
                    'child_name' => $child->ChildName,
                    'birthdate' => $child->BirthDate,
                ])->values()
            ),

            // xEducation
            'education' => $this->whenLoaded(
                'educations',
                fn () => $this->educations->map(fn ($education) => [
                    'id' => $education->PMID,
                    'education' => $education->Education,
                    'school' => $education->School,
                    'code' => $education->Codes,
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
                    'id' => $item->PMID,
                    'code' => $item->Codes,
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
                    'date_to' => ($item->WFrom && $item->WTo && now()->between($item->WFrom, $item->WTo)) ? 'PRESENT' : $item->WTo,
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

            // xReference
            'references' => $this->whenLoaded(
                'references',
                fn () => $this->references->map(fn ($item) => [
                    'id' => $item->PMID,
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
                    'id' => $item->PMID,
                    'training_name' => $item->Training,
                    'dates' => $item->Dates,
                    'num_hours' => $item->NumHours,
                    'conductor' => $item->Conductor,
                    'date_from' => $item->DateFrom,
                    'date_to' => $item->DateTo,
                    'type' => $item->type,
                ])->values()
            ),

            // xPWD
            'pwd' => $this->whenLoaded(
                'pwd',
                fn () => $this->pwd
                    ? [
                        'id' => $this->pwd->ID,
                        'chronic' => $this->pwd->chronic,
                        'psychosocial' => $this->pwd->Psychosocial,
                        'orthopedic' => $this->pwd->Orthopedic,
                        'communication' => $this->pwd->Communication,
                        'learning' => $this->pwd->Learning,
                        'mental' => $this->pwd->Mental,
                        'visual' => $this->pwd->Visual,
                    ]
                    : null
            ),
        ];
    }
}
