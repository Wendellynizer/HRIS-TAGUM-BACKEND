<?php

namespace App\Http\Requests\PDS;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePDSRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // * xPersonal
            'surname' => ['required', 'string', 'max:100'],
            'firstname' => ['required', 'string', 'max:100'],
            'middlename' => ['nullable', 'string', 'max:100'],
            'sex' => ['required', 'string', 'max:20'],
            'civil_status' => ['required', 'string', 'max:50'],
            'maidenname' => ['nullable', 'string', 'max:150'],
            'spouse_surname' => ['nullable', 'string', 'max:150'],
            'spouse_occupation' => ['nullable', 'string', 'max:150'],

            'tin_no' => ['nullable', 'string', 'max:50'],
            'gsis_no' => ['nullable', 'string', 'max:50'],
            'pagibig_no' => ['nullable', 'string', 'max:50'],
            'sss_no' => ['nullable', 'string', 'max:50'],
            'phealth_no' => ['nullable', 'string', 'max:50'],

            'citizenship' => ['required', 'string', 'max:100'],
            'religion' => ['nullable', 'string', 'max:100'],
            'birthdate' => ['required', 'date'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'heights' => ['nullable', 'numeric', 'between:0,999.99'],
            'weights' => ['nullable', 'numeric', 'between:0,999.99'],
            'blood_type' => ['nullable', 'string', 'max:10'],

            // 'address' => ['nullable', 'string', 'max:500'], handled in the backend by concatenating street/house, barangay, etc.
            'tel_no' => ['nullable', 'string', 'max:50'],

            'father_name' => ['nullable', 'string', 'max:150'],
            'father_birth' => ['nullable', 'date'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'mother_birth' => ['nullable', 'date'],

            // 'skills' => ['nullable', 'string'], leave blank
            // 'qualifications' => ['nullable', 'string'], leave blank

            'q1' => ['required', Rule::in(['YES', 'NO']), 'in:YES,NO'],
            'q11' => ['required', Rule::in(['YES', 'NO'])],
            'q2' => ['required', Rule::in(['YES', 'NO'])],
            'q22' => ['required', Rule::in(['YES', 'NO'])],
            'q3' => ['required', Rule::in(['YES', 'NO'])],
            'q4' => ['required', Rule::in(['YES', 'NO'])],
            'q5' => ['required', Rule::in(['YES', 'NO'])],
            'q6' => ['required', Rule::in(['YES', 'NO'])],
            'q7' => ['required', Rule::in(['YES', 'NO'])],

            'r1' => ['nullable', 'string', 'max:100'],
            'r11' => ['nullable', 'string', 'max:100'],
            'r2' => ['nullable', 'string', 'max:100'],
            'r3' => ['nullable', 'string', 'max:100'],
            'r4' => ['nullable', 'string', 'max:100'],
            'r5' => ['nullable', 'string', 'max:100'],
            'r6' => ['nullable', 'string', 'max:100'],
            'r7' => ['nullable', 'string', 'max:100'],

            'tax' => ['nullable', 'string', 'max:255'],
            // 'issued_at' => ['nullable', 'string', 'max:255'], // leave blank
            // 'issued_on' => ['nullable', 'date'], // leave blank
            // 'date_accomplished' => ['nullable', 'date'], // leave blank
            'profile_pic' => ['nullable', 'string', 'max:255'],

            // * xPersonalAddt
            'personal_addt' => ['required', 'array'],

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

            'personal_addt.ip' => ['nullable', 'string', 'max:100', Rule::in(['YES', 'NO'])],
            'personal_addt.ipr' => ['nullable', 'string', 'max:255'],
            'personal_addt.pwd' => ['nullable', 'string', 'max:100', Rule::in(['YES', 'NO'])],
            'personal_addt.pwdr' => ['nullable', 'string', 'max:255'],
            'personal_addt.solo_p' => ['nullable', 'string', 'max:100', Rule::in(['YES', 'NO'])],
            'personal_addt.solo_pr' => ['nullable', 'string', 'max:255'],

            'personal_addt.rhouse' => ['nullable', 'string', 'max:100'],
            'personal_addt.rstreet' => ['nullable', 'string', 'max:150'],
            'personal_addt.rsubdivision' => ['nullable', 'string', 'max:150'],
            'personal_addt.rbarangay' => ['required', 'string', 'max:150'],
            'personal_addt.rcity' => ['required', 'string', 'max:150'],
            'personal_addt.rprovince' => ['required', 'string', 'max:150'],
            'personal_addt.rregion' => ['required', 'string', 'max:150'],
            'personal_addt.rzip' => ['required', 'string', 'max:20'],

            'personal_addt.phouse' => ['nullable', 'string', 'max:100'],
            'personal_addt.pstreet' => ['nullable', 'string', 'max:150'],
            'personal_addt.psubdivision' => ['nullable', 'string', 'max:150'],
            'personal_addt.pbarangay' => ['required', 'string', 'max:150'],
            'personal_addt.pcity' => ['required', 'string', 'max:150'],
            'personal_addt.pprovince' => ['required', 'string', 'max:150'],
            'personal_addt.pregion' => ['required', 'string', 'max:100'],
            'personal_addt.pzip' => ['required', 'string', 'max:20'],

            'personal_addt.local' => ['nullable', 'string', 'max:100'],
            'personal_addt.localdetails' => ['nullable', 'string', 'max:255'],
            'personal_addt.country' => ['nullable', Rule::in(['0', '1', 0, 1]), 'max:100'],
            'personal_addt.countrydetails' => ['nullable', 'string', 'max:255'],
            'personal_addt.date_filed' => ['nullable', 'date'],
            'personal_addt.gender' => ['nullable', 'string', 'max:20'],
            'personal_addt.citizenship_status' => ['nullable', 'string', 'max:100'],
            'personal_addt.birth_country' => ['nullable', 'string', 'max:100'],
            'personal_addt.philsys_no' => ['nullable', 'string', 'max:50'],
            'personal_addt.pwd_id' => ['nullable', 'string', 'max:50'],

            // * xChildren
            'children' => ['nullable', 'array'],
            'children.*.child_name' => ['required', 'string', 'max:150'],
            'children.*.birthdate' => ['required', 'date'],

            // * xEducation
            'education' => ['nullable', 'array'],
            'education.*.education' => ['required', 'string', 'max:255'],
            'education.*.school' => ['required', 'string', 'max:255'],
            'education.*.code' => ['required', 'string', 'max:100'],
            'education.*.degree' => ['required', 'string', 'max:255'],
            'education.*.num_units' => ['nullable', 'numeric'],
            'education.*.year_level' => ['nullable', 'string', 'max:100'],
            'education.*.date_attended' => ['required', 'string', 'max:100'],
            'education.*.honors' => ['nullable', 'string', 'max:255'],
            'education.*.graduated' => ['required', 'string', 'max:50', Rule::in(['YES', 'NO'])],
            'education.*.orders' => ['integer'],

            // * xCivilService
            'civil_service' => ['nullable', 'array'],
            'civil_service.*.code' => ['required', 'string', 'max:100'],
            'civil_service.*.service' => ['required', 'string', 'max:255'],
            'civil_service.*.dates' => ['required', 'date'],
            'civil_service.*.rates' => ['numeric', 'decimal:0,2', 'between:0,100'],
            'civil_service.*.place' => ['required', 'string', 'max:255'],
            'civil_service.*.license_no' => ['nullable', 'string', 'max:100'],
            'civil_service.*.license_date' => ['nullable', 'date'],

            // * xWorkExperience
            'experience' => ['nullable', 'array'],
            'experience.*.date_from' => ['required', 'date'],
            'experience.*.date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'experience.*.position' => ['required', 'string', 'max:200'],
            'experience.*.company' => ['required', 'string', 'max:200'],
            'experience.*.salary' => ['required', 'numeric', 'decimal:0,2'],
            'experience.*.grade' => ['nullable', 'string', 'max:50'],
            'experience.*.status' => ['required', 'string', 'max:50'],
            'experience.*.is_government' => ['required', 'string', 'max:5', Rule::in(['YES', 'NO'])],

            // * xNGO
            'ngo' => ['nullable', 'array'],
            'ngo.*.org_name' => ['required', 'string', 'max:255'],
            'ngo.*.date_from' => ['required', 'date'],
            'ngo.*.date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'ngo.*.no_hours' => ['required', 'numeric'],
            'ngo.*.org_position' => ['required', 'string', 'max:255'],

            // * xNonAcademic
            'non_academic' => ['nullable', 'array'],
            'non_academic.*.non_academic_name' => ['required', 'string', 'max:255'],

            // * xOrganization
            'organization' => ['nullable', 'array'],
            'organization.*.org_name' => ['required', 'string', 'max:255'],

            // * xReferences
            'references' => ['nullable', 'array'],
            'references.*.name' => ['required', 'string', 'max:255'],
            'references.*.address' => ['required', 'string', 'max:500'],
            'references.*.tel_no' => ['nullable', 'string', 'max:50'],

            // * xSkills
            'skills_list' => ['nullable', 'array'],
            'skills_list.*.skill_name' => ['required', 'string', 'max:255'],

            // * xTrainings
            'trainings' => ['nullable', 'array'],
            'trainings.*.training_name' => ['required', 'string', 'max:255'],
            // 'trainings.*.dates' => ['required', 'string', 'max:100'],
            'trainings.*.num_hours' => ['required', 'numeric'],
            'trainings.*.conductor' => ['required', 'string', 'max:255'],
            'trainings.*.date_from' => ['required', 'date'],
            'trainings.*.date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'trainings.*.type' => ['nullable', 'string', 'max:100'],

            // * xPWD
            'pwd' => ['sometimes', 'nullable', 'array'],
            'pwd.chronic' => ['required_with:pwd', 'in:0,1'],
            'pwd.psychosocial' => ['required_with:pwd', 'in:0,1'],
            'pwd.orthopedic' => ['required_with:pwd', 'in:0,1'],
            'pwd.communication' => ['required_with:pwd', 'in:0,1'],
            'pwd.learning' => ['required_with:pwd', 'in:0,1'],
            'pwd.mental' => ['required_with:pwd', 'in:0,1'],
            'pwd.visual' => ['required_with:pwd', 'in:0,1'],
        ];
    }
}
