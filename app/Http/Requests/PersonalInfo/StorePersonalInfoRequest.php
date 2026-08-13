<?php

namespace App\Http\Requests\PersonalInfo;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePersonalInfoRequest extends FormRequest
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
            'spouse_name' => ['nullable', 'string', 'max:150'],
            'occupation' => ['nullable', 'string', 'max:150'],

            'tin_no' => ['nullable', 'string', 'max:50'],
            'gsis_no' => ['nullable', 'string', 'max:50'],
            'pagibig_no' => ['nullable', 'string', 'max:50'],
            'sss_no' => ['nullable', 'string', 'max:50'],
            'phealth_no' => ['nullable', 'string', 'max:50'],

            'citizenship' => ['nullable', 'string', 'max:100'],
            'religion' => ['nullable', 'string', 'max:100'],
            'birthdate' => ['required', 'date'],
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
            'personal_addt.rbarangay' => ['required', 'string', 'max:150'],
            'personal_addt.rcity' => ['required', 'string', 'max:150'],
            'personal_addt.rprovince' => ['required', 'string', 'max:150'],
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
            'personal_addt.country' => ['nullable', 'string', 'max:100'],
            'personal_addt.countrydetails' => ['nullable', 'string', 'max:255'],
            'personal_addt.date_filed' => ['nullable', 'date'],
            'personal_addt.gender' => ['nullable', 'string', 'max:20'],
            'personal_addt.citizenship_status' => ['nullable', 'string', 'max:100'],
            'personal_addt.birth_country' => ['nullable', 'string', 'max:100'],

            // * xChildren
            'children' => ['nullable', 'array'],
            'children.*.child_name' => ['required', 'string', 'max:150'],
            'children.*.birthdate' => ['required', 'date'],

            // * xEducation
            'education' => ['nullable', 'array'],
            'education.*.school' => ['required', 'string', 'max:255'],
            'education.*.codes' => ['nullable', 'string', 'max:100'],
            'education.*.degree' => ['nullable', 'string', 'max:255'],
            'education.*.num_units' => ['nullable', 'numeric'],
            'education.*.year_level' => ['nullable', 'string', 'max:100'],
            'education.*.date_attended' => ['nullable', 'date'],
            'education.*.honors' => ['nullable', 'string', 'max:255'],
            'education.*.graduated' => ['nullable', 'string', 'max:50'],
            'education.*.orders' => ['nullable', 'integer'],

            // * xCivilService
            'civil_service' => ['nullable', 'array'],
            'civil_service.*.codes' => ['nullable', 'string', 'max:100'],
            'civil_service.*.service' => ['required', 'string', 'max:255'],
            'civil_service.*.dates' => ['nullable', 'date'],
            'civil_service.*.rates' => ['nullable', 'string', 'max:100'],
            'civil_service.*.place' => ['nullable', 'string', 'max:255'],
            'civil_service.*.license_no' => ['nullable', 'string', 'max:100'],
            'civil_service.*.license_date' => ['nullable', 'date'],

            // * xWorkExperience
            'experience' => ['nullable', 'array'],
            'experience.*.date_from' => ['nullable', 'date'],
            'experience.*.date_to' => ['nullable', 'date'],
            'experience.*.position' => ['required', 'string', 'max:255'],
            'experience.*.company' => ['required', 'string', 'max:255'],
            'experience.*.salary' => ['nullable', 'numeric'],
            'experience.*.grade' => ['nullable', 'string', 'max:100'],
            'experience.*.status' => ['nullable', 'string', 'max:100'],
            'experience.*.is_government' => ['nullable', 'string', Rule::in(['YES', 'NO'])],

            // * xNGO
            'ngo' => ['nullable', 'array'],
            'ngo.*.org_name' => ['required', 'string', 'max:255'],
            'ngo.*.date_from' => ['nullable', 'date'],
            'ngo.*.date_to' => ['nullable', 'date'],
            'ngo.*.no_hours' => ['nullable', 'numeric'],
            'ngo.*.org_position' => ['nullable', 'string', 'max:255'],

            // * xNonAcademic
            'non_academic' => ['nullable', 'array'],
            'non_academic.*.non_academic_name' => ['required', 'string', 'max:255'],

            // * xOrganization
            'organization' => ['nullable', 'array'],
            'organization.*.org_name' => ['required', 'string', 'max:255'],

            // * xPersonalDiversity
            'personal_diversity' => ['nullable', 'array'],
            'personal_diversity.religion' => ['nullable', 'string', 'max:100'],
            'personal_diversity.ethnicity' => ['nullable', 'string', 'max:100'],
            'personal_diversity.indigenous_group' => ['nullable', 'string', 'max:100'],
            'personal_diversity.pwd' => ['nullable', 'string', 'max:100'],
            'personal_diversity.solo_parent' => ['nullable', 'string', Rule::in([1, 0])],

            // * xReferences
            'references' => ['nullable', 'array'],
            'references.*.name' => ['required', 'string', 'max:255'],
            'references.*.address' => ['nullable', 'string', 'max:500'],
            'references.*.tel_no' => ['nullable', 'string', 'max:50'],

            // * xSkills
            'skills_list' => ['nullable', 'array'],
            'skills_list.*.skill_name' => ['required', 'string', 'max:255'],

            // * xTrainings
            'trainings' => ['nullable', 'array'],
            'trainings.*.training_name' => ['required', 'string', 'max:255'],
            'trainings.*.dates' => ['nullable', 'string', 'max:100'],
            'trainings.*.num_hours' => ['nullable', 'numeric'],
            'trainings.*.conductor' => ['nullable', 'string', 'max:255'],
            'trainings.*.date_from' => ['nullable', 'date'],
            'trainings.*.date_to' => ['nullable', 'date'],
            'trainings.*.type' => ['nullable', 'string', 'max:100'],
        ];
    }
}
