<?php

namespace App\Http\Requests\PersonalInfo;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePersonalInfoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // * xPersonal

            'surname' => ['sometimes', 'required', 'string', 'max:100'],
            'firstname' => ['sometimes', 'required', 'string', 'max:100'],
            'middlename' => ['nullable', 'string', 'max:100'],
            'sex' => ['sometimes', 'required', 'string', 'max:20'],
            'civil_status' => ['sometimes', 'required', 'string', 'max:50'],
            'maidenname' => ['nullable', 'string', 'max:150'],
            'spouse_name' => ['nullable', 'string', 'max:150'],
            'occupation' => ['nullable', 'string', 'max:150'],

            'tin_no' => ['nullable', 'string', 'max:50'],
            'gsis_no' => ['nullable', 'string', 'max:50'],
            'pagibig_no' => ['nullable', 'string', 'max:50'],
            'sss_no' => ['nullable', 'string', 'max:50'],
            'phealth_no' => ['nullable', 'string', 'max:50'],

            'citizenship' => ['nullable', 'string', 'max:100'],
            'religion' => ['nullable', 'string', 'max:100'],
            'birthdate' => ['sometimes', 'required', 'date'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'heights' => ['nullable', 'numeric'],
            'weights' => ['nullable', 'numeric'],
            'blood_type' => ['nullable', 'string', 'max:10'],

            'address' => ['nullable', 'string', 'max:500'],
            'tel_no' => ['nullable', 'string', 'max:50'],

            'father_name' => ['nullable', 'string', 'max:150'],
            'father_birth' => ['nullable', 'date'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'mother_birth' => ['nullable', 'date'],

            'skills' => ['nullable', 'string'],
            'qualifications' => ['nullable', 'string'],

            'q1' => ['nullable', Rule::in(['YES', 'NO'])],
            'q11' => ['nullable', Rule::in(['YES', 'NO'])],
            'q2' => ['nullable', Rule::in(['YES', 'NO'])],
            'q22' => ['nullable', Rule::in(['YES', 'NO'])],
            'q3' => ['nullable', Rule::in(['YES', 'NO'])],
            'q4' => ['nullable', Rule::in(['YES', 'NO'])],
            'q5' => ['nullable', Rule::in(['YES', 'NO'])],
            'q6' => ['nullable', Rule::in(['YES', 'NO'])],
            'q7' => ['nullable', Rule::in(['YES', 'NO'])],

            'r1' => ['nullable', 'string', 'max:100'],
            'r11' => ['nullable', 'string', 'max:100'],
            'r2' => ['nullable', 'string', 'max:100'],
            'r3' => ['nullable', 'string', 'max:100'],
            'r4' => ['nullable', 'string', 'max:100'],
            'r5' => ['nullable', 'string', 'max:100'],
            'r6' => ['nullable', 'string', 'max:100'],
            'r7' => ['nullable', 'string', 'max:100'],

            'tax' => ['nullable', 'string', 'max:255'],
            'issued_at' => ['nullable', 'string', 'max:255'],
            'issued_on' => ['nullable', 'date'],
            'date_accomplished' => ['nullable', 'date'],
            'profile_pic' => ['nullable', 'string', 'max:255'],

            // * xPersonalAddt
            'personal_addt' => ['nullable', 'array'],

            'personal_addt.email_add' => ['nullable', 'email', 'max:255'],
            'personal_addt.mobile_no' => ['nullable', 'string', 'max:20'],

            'personal_addt.spouse_firstname' => ['nullable', 'string', 'max:100'],
            'personal_addt.spouse_middlename' => ['nullable', 'string', 'max:100'],
            'personal_addt.spouse_employer' => ['nullable', 'string', 'max:100'],
            'personal_addt.spouse_employer_address' => ['nullable', 'string', 'max:255'],
            'personal_addt.spouse_telephone_no' => ['nullable', 'string', 'max:20'],

            'personal_addt.father_firstname' => ['nullable', 'string', 'max:100'],
            'personal_addt.father_middlename' => ['nullable', 'string', 'max:100'],
            'personal_addt.mother_firstname' => ['nullable', 'string', 'max:100'],
            'personal_addt.mother_middlename' => ['nullable', 'string', 'max:100'],

            'personal_addt.ip' => ['nullable', 'string', 'max:100'],
            'personal_addt.ipr' => ['nullable', 'string', 'max:255'],
            'personal_addt.pwd' => ['nullable', 'string', 'max:100'],
            'personal_addt.pwdr' => ['nullable', 'string', 'max:255'],
            'personal_addt.solo_p' => ['nullable', 'string', 'max:100'],
            'personal_addt.solo_pr' => ['nullable', 'string', 'max:255'],

            'personal_addt.rhouse' => ['nullable', 'string', 'max:100'],
            'personal_addt.rstreet' => ['nullable', 'string', 'max:150'],
            'personal_addt.rsubdivision' => ['nullable', 'string', 'max:150'],
            'personal_addt.rbarangay' => ['nullable', 'string', 'max:150'],
            'personal_addt.rcity' => ['nullable', 'string', 'max:150'],
            'personal_addt.rprovince' => ['nullable', 'string', 'max:150'],
            'personal_addt.rzip' => ['nullable', 'string', 'max:20'],

            'personal_addt.phouse' => ['nullable', 'string', 'max:100'],
            'personal_addt.pstreet' => ['nullable', 'string', 'max:150'],
            'personal_addt.psubdivision' => ['nullable', 'string', 'max:150'],
            'personal_addt.pbarangay' => ['nullable', 'string', 'max:150'],
            'personal_addt.pcity' => ['nullable', 'string', 'max:150'],
            'personal_addt.pprovince' => ['nullable', 'string', 'max:150'],
            'personal_addt.pregion' => ['nullable', 'string', 'max:100'],
            'personal_addt.pzip' => ['nullable', 'string', 'max:20'],

            'personal_addt.local' => ['nullable', 'string', 'max:100'],
            'personal_addt.localdetails' => ['nullable', 'string', 'max:255'],
            'personal_addt.country' => ['nullable', 'string', 'max:100'],
            'personal_addt.countrydetails' => ['nullable', 'string', 'max:255'],
            'personal_addt.date_filed' => ['nullable', 'date'],
            'personal_addt.gender' => ['nullable', 'string', 'max:20'],
            'personal_addt.citizenship_status' => ['nullable', 'string', 'max:100'],
            'personal_addt.birth_country' => ['nullable', 'string', 'max:100'],
        ];
    }
}
