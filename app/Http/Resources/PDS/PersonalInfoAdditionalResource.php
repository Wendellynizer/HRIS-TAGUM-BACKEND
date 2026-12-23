<?php

namespace App\Http\Resources\PDS;

use App\Enums\CitizenshipStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PersonalInfoAdditionalResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'email_add' => $this->EmailAdd,
            'mobile_no' => $this->CellphoneNo,
            'spouse_firstname' => $this->SpouseFirstname,
            'spouse_middlename' => $this->SpouseMiddlename,
            'spouse_employer' => $this->SpouseEmployer,
            'spouse_employer_address' => $this->SpouseEmpAddress,
            'spouse_telephone_no' => $this->SpouseEmpTel,
            'father_firstname' => $this->FatherFirstname,
            'father_middlename' => $this->FatherMiddlename,
            'mother_firstname' => $this->MotherFirstname,
            'mother_middlename' => $this->MotherMiddlename,
            'ip' => $this->IP,
            'ipr' => $this->IPR,
            'pwd' => $this->PWD,
            'pwdr' => $this->PWDR,
            'solo_p' => $this->SoloP,
            'solo_pr' => $this->SoloPR,
            'rhouse' => $this->Rhouse,
            'rstreet' => $this->Rstreet,
            'rsubdivision' => $this->Rsubdivision,
            'rbarangay' => $this->Rbarangay,
            'rcity' => $this->Rcity,
            'rprovince' => $this->Rprovince,
            'rregion' => $this->Rregion,
            'rzip' => $this->Rzip,
            'phouse' => $this->Phouse,
            'pstreet' => $this->Pstreet,
            'psubdivision' => $this->Psubdivision,
            'pbarangay' => $this->Pbarangay,
            'pcity' => $this->Pcity,
            'pprovince' => $this->Pprovince,
            'pregion' => $this->Pregion,
            'pzip' => $this->Pzip,
            'local' => $this->local,
            'localdetails' => $this->localdetails,
            'country' => $this->country,
            'countrydetails' => $this->countrydetails,
            'date_filed' => $this->datefiled,
            'gender' => $this->gender,
            'citizenship_status' => CitizenshipStatus::tryFromValue($this->citizenshipStatus)?->value,
            'birth_country' => $this->birthcountry,
            'philsys_no' => $this->PhilSysNo,
            'pwd_id' => $this->pwd_id,
        ];
    }
}
