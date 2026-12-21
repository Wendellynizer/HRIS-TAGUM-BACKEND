<?php

namespace App\Http\Resources;

use App\Http\Resources\PDS\ChildrenResource;
use App\Http\Resources\PDS\CivilServiceResource;
use App\Http\Resources\PDS\EducationResource;
use App\Http\Resources\PDS\NGOResource;
use App\Http\Resources\PDS\NonAcademicResource;
use App\Http\Resources\PDS\OrganizationResource;
use App\Http\Resources\PDS\PersonalInfoAdditionalResource;
use App\Http\Resources\PDS\PWDResource;
use App\Http\Resources\PDS\ReferenceResource;
use App\Http\Resources\PDS\SkillResource;
use App\Http\Resources\PDS\TrainingResource;
use App\Http\Resources\PDS\WorkExperienceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PDSResource extends JsonResource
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
            'middlename' => $this->MIddlename,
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
            'profile_pic' => $this->Pics ? Storage::disk('external_storage')->url($this->Pics) : null,

            'personal_addt' => PersonalInfoAdditionalResource::make($this->whenLoaded('personalInfoAdditional')),

            'children' => ChildrenResource::collection($this->whenLoaded('children')),
            'education' => EducationResource::collection($this->whenLoaded('educations')),
            'civil_service' => CivilServiceResource::collection($this->whenLoaded('civilServices')),
            'experience' => WorkExperienceResource::collection($this->whenLoaded('workExperiences')),
            'ngo' => NGOResource::collection($this->whenLoaded('ngos')),
            'non_academic' => NonAcademicResource::collection($this->whenLoaded('nonAcademics')),
            'organization' => OrganizationResource::collection($this->whenLoaded('organizations')),
            'references' => ReferenceResource::collection($this->whenLoaded('references')),
            'skills_list' => SkillResource::collection($this->whenLoaded('skills')),
            'trainings' => TrainingResource::collection($this->whenLoaded('trainings')),

            'pwd' => PWDResource::make($this->whenLoaded('pwd')),
        ];
    }
}
