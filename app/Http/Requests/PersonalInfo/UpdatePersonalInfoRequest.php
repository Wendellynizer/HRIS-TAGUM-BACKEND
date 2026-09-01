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
            ...$this->personalRules(),
            ...$this->personalAdditionalRules(),
            ...$this->pwdRules(),
            ...$this->childrenRules(),
            ...$this->educationRules(),
            ...$this->civilServiceRules(),
            ...$this->experienceRules(),
            ...$this->ngoRules(),
            ...$this->nonAcademicRules(),
            ...$this->organizationRules(),
            ...$this->referencesRules(),
            ...$this->skillsRules(),
            ...$this->trainingRules(),
        ];
    }

    private function pwdRules(): array
    {
        return [
            // * xPWD
            'pwd' => ['sometimes', 'nullable'],
            'pwd.chronic' => ['sometimes', 'required', 'in:0,1'],
            'pwd.psychosocial' => ['sometimes', 'required', 'in:0,1'],
            'pwd.orthopedic' => ['sometimes', 'required', 'in:0,1'],
            'pwd.communication' => ['sometimes', 'required', 'in:0,1'],
            'pwd.learning' => ['sometimes', 'required', 'in:0,1'],
            'pwd.mental' => ['sometimes', 'required', 'in:0,1'],
            'pwd.visual' => ['sometimes', 'required', 'in:0,1'],
        ];
    }

    private function personalRules(): array
    {
        return [
            // * xPersonal
            'surname' => ['sometimes', 'required', 'string', 'max:100'],
            'firstname' => ['sometimes', 'required', 'string', 'max:100'],
            'middlename' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sex' => ['sometimes', 'required', 'string', 'max:20'],
            'civil_status' => ['sometimes', 'required', 'string', 'max:50'],
            'maidenname' => ['sometimes', 'nullable', 'string', 'max:150'],
            'spouse_surname' => ['sometimes', 'nullable', 'string', 'max:150'],
            'spouse_occupation' => ['sometimes', 'nullable', 'string', 'max:150'],

            'tin_no' => ['sometimes', 'nullable', 'string', 'max:50'],
            'gsis_no' => ['sometimes', 'nullable', 'string', 'max:50'],
            'pagibig_no' => ['sometimes', 'nullable', 'string', 'max:50'],
            'sss_no' => ['sometimes', 'nullable', 'string', 'max:50'],
            'phealth_no' => ['sometimes', 'nullable', 'string', 'max:50'],

            'citizenship' => ['sometimes', 'nullable', 'string', 'max:100'],
            'religion' => ['sometimes', 'nullable', 'string', 'max:100'],
            'birthdate' => ['sometimes', 'required', 'date'],
            'birth_place' => ['sometimes', 'nullable', 'string', 'max:255'],
            'heights' => ['sometimes', 'nullable', 'numeric', 'between:0,999.99'],
            'weights' => ['sometimes', 'nullable', 'numeric', 'between:0,999.99'],
            'blood_type' => ['sometimes', 'nullable', 'string', 'max:10'],

            // 'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'tel_no' => ['sometimes', 'nullable', 'string', 'max:50'],

            'father_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'father_birth' => ['sometimes', 'nullable', 'date'],
            'mother_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'mother_birth' => ['sometimes', 'nullable', 'date'],

            // 'skills' => ['sometimes', 'nullable', 'string'],
            // 'qualifications' => ['sometimes', 'nullable', 'string'],

            'q1' => ['sometimes', 'required', Rule::in(['YES', 'NO'])],
            'q11' => ['sometimes', 'required', Rule::in(['YES', 'NO'])],
            'q2' => ['sometimes', 'required', Rule::in(['YES', 'NO'])],
            'q22' => ['sometimes', 'required', Rule::in(['YES', 'NO'])],
            'q3' => ['sometimes', 'required', Rule::in(['YES', 'NO'])],
            'q4' => ['sometimes', 'required', Rule::in(['YES', 'NO'])],
            'q5' => ['sometimes', 'required', Rule::in(['YES', 'NO'])],
            'q6' => ['sometimes', 'required', Rule::in(['YES', 'NO'])],
            'q7' => ['sometimes', 'required', Rule::in(['YES', 'NO'])],

            'r1' => ['sometimes', 'nullable', 'string', 'max:100'],
            'r11' => ['sometimes', 'nullable', 'string', 'max:100'],
            'r2' => ['sometimes', 'nullable', 'string', 'max:100'],
            'r3' => ['sometimes', 'nullable', 'string', 'max:100'],
            'r4' => ['sometimes', 'nullable', 'string', 'max:100'],
            'r5' => ['sometimes', 'nullable', 'string', 'max:100'],
            'r6' => ['sometimes', 'nullable', 'string', 'max:100'],
            'r7' => ['sometimes', 'nullable', 'string', 'max:100'],

            'tax' => ['sometimes', 'nullable', 'string', 'max:255'],
            // 'issued_at' => ['sometimes', 'nullable', 'string', 'max:255'],
            // 'issued_on' => ['sometimes', 'nullable', 'date'],
            // 'date_accomplished' => ['sometimes', 'nullable', 'date'],
            'profile_pic' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    private function personalAdditionalRules(): array
    {
        return [
            // * xPersonalAddt
            'personal_addt' => ['sometimes', 'array'],

            'personal_addt.email_add' => ['sometimes', 'nullable', 'email', 'max:255'],
            'personal_addt.mobile_no' => ['sometimes', 'nullable', 'string', 'max:20'],

            'personal_addt.spouse_firstname' => ['sometimes', 'nullable', 'string', 'max:100'],
            'personal_addt.spouse_middlename' => ['sometimes', 'nullable', 'string', 'max:100'],
            'personal_addt.spouse_employer' => ['sometimes', 'nullable', 'string', 'max:100'],
            'personal_addt.spouse_employer_address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'personal_addt.spouse_telephone_no' => ['sometimes', 'nullable', 'string', 'max:20'],

            'personal_addt.father_firstname' => ['sometimes', 'nullable', 'string', 'max:100'],
            'personal_addt.father_middlename' => ['sometimes', 'nullable', 'string', 'max:100'],
            'personal_addt.mother_firstname' => ['sometimes', 'nullable', 'string', 'max:100'],
            'personal_addt.mother_middlename' => ['sometimes', 'nullable', 'string', 'max:100'],

            'personal_addt.ip' => ['sometimes', 'nullable', 'string', 'max:100', Rule::in(['YES', 'NO'])],
            'personal_addt.ipr' => ['sometimes', 'nullable', 'string', 'max:255'],
            'personal_addt.pwd' => ['sometimes', 'nullable', 'string', 'max:100', Rule::in(['YES', 'NO'])],
            'personal_addt.pwdr' => ['sometimes', 'nullable', 'string', 'max:255'],
            'personal_addt.solo_p' => ['sometimes', 'nullable', 'string', 'max:100', Rule::in(['YES', 'NO'])],
            'personal_addt.solo_pr' => ['sometimes', 'nullable', 'string', 'max:255'],

            'personal_addt.rhouse' => ['sometimes', 'nullable', 'string', 'max:100'],
            'personal_addt.rstreet' => ['sometimes', 'nullable', 'string', 'max:150'],
            'personal_addt.rsubdivision' => ['sometimes', 'nullable', 'string', 'max:150'],
            'personal_addt.rbarangay' => ['sometimes', 'required', 'string', 'max:150'],
            'personal_addt.rcity' => ['sometimes', 'required', 'string', 'max:150'],
            'personal_addt.rprovince' => ['sometimes', 'required', 'string', 'max:150'],
            'personal_addt.rregion' => ['sometimes', 'required', 'string', 'max:150'],
            'personal_addt.rzip' => ['sometimes', 'required', 'string', 'max:20'],

            'personal_addt.phouse' => ['sometimes', 'nullable', 'string', 'max:100'],
            'personal_addt.pstreet' => ['sometimes', 'nullable', 'string', 'max:150'],
            'personal_addt.psubdivision' => ['sometimes', 'nullable', 'string', 'max:150'],
            'personal_addt.pbarangay' => ['sometimes', 'required', 'string', 'max:150'],
            'personal_addt.pcity' => ['sometimes', 'required', 'string', 'max:150'],
            'personal_addt.pprovince' => ['sometimes', 'required', 'string', 'max:150'],
            'personal_addt.pregion' => ['sometimes', 'required', 'string', 'max:100'],
            'personal_addt.pzip' => ['sometimes', 'required', 'string', 'max:20'],

            'personal_addt.local' => ['sometimes', 'nullable', 'string', 'max:100'],
            'personal_addt.localdetails' => ['sometimes', 'nullable', 'string', 'max:255'],
            'personal_addt.country' => ['sometimes', 'nullable', 'string', 'max:100'],
            'personal_addt.countrydetails' => ['sometimes', 'nullable', 'string', 'max:255'],
            'personal_addt.date_filed' => ['sometimes', 'nullable', 'date'],
            'personal_addt.gender' => ['sometimes', 'required', 'string', 'max:20'],
            'personal_addt.citizenship_status' => ['sometimes', 'nullable', 'string', 'max:100'],
            'personal_addt.birth_country' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    private function childrenRules(): array
    {
        return [
            // * xChildren
            'children' => ['sometimes', 'array'],
            'children.created' => ['sometimes', 'array'],
            'children.created.*.child_name' => ['required', 'string', 'max:150'],
            'children.created.*.birthdate' => ['required', 'date'],

            'children.updated' => ['sometimes', 'array'],
            'children.updated.*.pmid' => ['required', 'integer'],
            'children.updated.*.child_name' => ['sometimes', 'string', 'max:150'],
            'children.updated.*.birthdate' => ['sometimes', 'date'],

            'children.deleted' => ['sometimes', 'array'],
            'children.deleted.*' => ['required', 'integer'],
        ];
    }

    private function educationRules(): array
    {
        return [
            // * xEducation
            'education' => ['sometimes', 'array'],
            'education.created.*.education' => ['required', 'string', 'max:255'],
            'education.created.*.school' => ['required', 'string', 'max:255'],
            'education.created.*.code' => ['required', 'string', 'max:100'],
            'education.created.*.degree' => ['required', 'string', 'max:255'],
            'education.created.*.num_units' => ['nullable', 'numeric'],
            'education.created.*.year_level' => ['nullable', 'string', 'max:100'],
            'education.created.*.date_attended' => ['required', 'string', 'max:100'],
            'education.created.*.honors' => ['nullable', 'string', 'max:255'],
            'education.created.*.graduated' => ['required', 'string', 'max:50', Rule::in(['YES', 'NO'])],
            'education.created.*.orders' => ['integer'],

            'education.updated' => ['sometimes', 'array'],
            'education.updated.*.pmid' => ['required', 'integer'],
            'education.updated.*.education' => ['sometimes', 'required', 'string', 'max:255'],
            'education.updated.*.school' => ['sometimes', 'required', 'string', 'max:255'],
            'education.updated.*.code' => ['sometimes', 'required', 'string', 'max:100'],
            'education.updated.*.degree' => ['sometimes', 'required', 'string', 'max:255'],
            'education.updated.*.num_units' => ['sometimes', 'nullable', 'numeric'],
            'education.updated.*.year_level' => ['sometimes', 'nullable', 'string', 'max:100'],
            'education.updated.*.date_attended' => ['sometimes', 'required', 'string', 'max:100'],
            'education.updated.*.honors' => ['sometimes', 'nullable', 'string', 'max:255'],
            'education.updated.*.graduated' => ['sometimes', 'required', 'string', 'max:50', Rule::in(['YES', 'NO'])],
            'education.updated.*.orders' => ['sometimes', 'integer'],

            'education.deleted' => ['sometimes', 'array'],
            'education.deleted.*' => ['required', 'integer'],
        ];
    }

    private function civilServiceRules(): array
    {
        return [
            // * xCivilService
            'civil_service' => ['sometimes', 'array'],
            'civil_service.created' => ['sometimes', 'array'],
            'civil_service.created.*.code' => ['required', 'string', 'max:100'],
            'civil_service.created.*.service' => ['required', 'string', 'max:255'],
            'civil_service.created.*.dates' => ['required', 'date'],
            'civil_service.created.*.rates' => ['numeric', 'decimal:0,2', 'max:100'],
            'civil_service.created.*.place' => ['required', 'string', 'max:255'],
            'civil_service.created.*.license_no' => ['nullable', 'string', 'max:100'],
            'civil_service.created.*.license_date' => ['nullable', 'date'],

            'civil_service.updated' => ['sometimes', 'array'],
            'civil_service.updated.*.pmid' => ['required', 'integer'],
            'civil_service.updated.*.code' => ['sometimes', 'required', 'string', 'max:100'],
            'civil_service.updated.*.service' => ['sometimes', 'required', 'string', 'max:255'],
            'civil_service.updated.*.dates' => ['sometimes', 'required', 'date'],
            'civil_service.updated.*.rates' => ['sometimes', 'decimal:0,2', 'max:100'],
            'civil_service.updated.*.place' => ['sometimes', 'required', 'string', 'max:255'],
            'civil_service.updated.*.license_no' => ['sometimes', 'nullable', 'string', 'max:100'],
            'civil_service.updated.*.license_date' => ['sometimes', 'nullable', 'date'],

            'civil_service.deleted' => ['sometimes', 'array'],
            'civil_service.deleted.*' => ['required', 'integer'],
        ];
    }

    private function experienceRules(): array
    {
        return [
            // * xWorkExperience
            'experience' => ['sometimes', 'array'],
            'experience.created.*.date_from' => ['required', 'date'],
            'experience.created.*.date_to' => ['required', 'date'],
            'experience.created.*.position' => ['required', 'string', 'max:200'],
            'experience.created.*.company' => ['required', 'string', 'max:200'],
            'experience.created.*.salary' => ['required', 'numeric', 'decimal:0,2'],
            'experience.created.*.grade' => ['nullable', 'string', 'max:50'],
            'experience.created.*.status' => ['required', 'string', 'max:50'],
            'experience.created.*.is_government' => ['required', 'string', 'max:5', Rule::in(['YES', 'NO'])],

            'experience.updated' => ['sometimes', 'array'],
            'experience.updated.*.id' => ['required', 'integer'],
            'experience.updated.*.date_from' => ['sometimes', 'required', 'date'],
            'experience.updated.*.date_to' => ['sometimes', 'required', 'date'],
            'experience.updated.*.position' => ['sometimes', 'required', 'string', 'max:255'],
            'experience.updated.*.company' => ['sometimes', 'required', 'string', 'max:255'],
            'experience.updated.*.salary' => ['sometimes', 'required', 'numeric'],
            'experience.updated.*.grade' => ['sometimes', 'nullable', 'string', 'max:100'],
            'experience.updated.*.status' => ['sometimes', 'required', 'string', 'max:100'],
            'experience.updated.*.is_government' => ['sometimes', 'required', 'string', Rule::in(['YES', 'NO'])],

            'experience.deleted' => ['sometimes', 'array'],
            'experience.deleted.*' => ['required', 'integer'],
        ];
    }

    private function ngoRules(): array
    {
        return [
            // * xNGO
            'ngo' => ['sometimes', 'array'],
            'ngo.created.*.org_name' => ['required', 'string', 'max:255'],
            'ngo.created.*.date_from' => ['required', 'date'],
            'ngo.created.*.date_to' => ['required', 'date'],
            'ngo.created.*.no_hours' => ['required', 'numeric'],
            'ngo.created.*.org_position' => ['required', 'string', 'max:255'],

            'ngo.updated' => ['sometimes', 'array'],
            'ngo.updated.*.id' => ['required', 'integer'],
            'ngo.updated.*.org_name' => ['sometimes', 'required', 'string', 'max:255'],
            'ngo.updated.*.date_from' => ['sometimes', 'required', 'date'],
            'ngo.updated.*.date_to' => ['sometimes', 'required', 'date'],
            'ngo.updated.*.no_hours' => ['sometimes', 'required', 'numeric'],
            'ngo.updated.*.org_position' => ['sometimes', 'required', 'string', 'max:255'],

            'ngo.deleted' => ['sometimes', 'array'],
            'ngo.deleted.*' => ['required', 'integer'],
        ];
    }

    private function nonAcademicRules(): array
    {
        return [
            // * xNonAcademic
            'non_academic' => ['sometimes', 'array'],
            'non_academic.created' => ['sometimes', 'array'],
            'non_academic.created.*.non_academic_name' => ['required', 'string', 'max:255'],

            'non_academic.updated' => ['sometimes', 'array'],
            'non_academic.updated.*.id' => ['required', 'integer'],
            'non_academic.updated.*.non_academic_name' => ['sometimes', 'required', 'string', 'max:255'],

            'non_academic.deleted' => ['sometimes', 'array'],
            'non_academic.deleted.*' => ['required', 'integer'],
        ];
    }

    private function organizationRules(): array
    {
        return [
            // * xOrganization
            'organization' => ['sometimes', 'array'],
            'organization.created' => ['sometimes', 'array'],
            'organization.created.*.org_name' => ['required', 'string', 'max:255'],

            'organization.updated' => ['sometimes', 'array'],
            'organization.updated.*.id' => ['required', 'integer'],
            'organization.updated.*.org_name' => ['sometimes', 'required', 'string', 'max:255'],

            'organization.deleted' => ['sometimes', 'array'],
            'organization.deleted.*' => ['required', 'integer'],
        ];
    }

    private function referencesRules(): array
    {
        return [
            // * xReferences
            'references' => ['sometimes', 'array'],
            'references.created' => ['sometimes', 'array'],
            'references.created.*.name' => ['required', 'string', 'max:255'],
            'references.created.*.address' => ['required', 'string', 'max:500'],
            'references.created.*.tel_no' => ['nullable', 'string', 'max:50'],

            'references.updated' => ['sometimes', 'array'],
            'references.updated.*.pmid' => ['required', 'integer'],
            'references.updated.*.name' => ['sometimes', 'required', 'string', 'max:255'],
            'references.updated.*.address' => ['sometimes', 'required', 'string', 'max:500'],
            'references.updated.*.tel_no' => ['sometimes', 'nullable', 'string', 'max:50'],

            'references.deleted' => ['sometimes', 'array'],
            'references.deleted.*' => ['required', 'integer'],
        ];
    }

    private function skillsRules(): array
    {
        return [
            // * xSkills
            'skills_list' => ['sometimes', 'array'],
            'skills_list.created' => ['sometimes', 'array'],
            'skills_list.created.*.skill_name' => ['required', 'string', 'max:255'],

            'skills_list.updated' => ['sometimes', 'array'],
            'skills_list.updated.*.id' => ['required', 'integer'],
            'skills_list.updated.*.skill_name' => ['sometimes', 'required', 'string', 'max:255'],

            'skills_list.deleted' => ['sometimes', 'array'],
            'skills_list.deleted.*' => ['required', 'integer'],

        ];
    }

    private function trainingRules(): array
    {
        return [
            // * xTrainings
            'trainings' => ['sometimes', 'array'],
            'trainings.created.*.training_name' => ['required', 'string', 'max:255'],
            'trainings.created.*.dates' => ['required', 'string', 'max:100'],
            'trainings.created.*.num_hours' => ['required', 'numeric'],
            'trainings.created.*.conductor' => ['required', 'string', 'max:255'],
            'trainings.created.*.date_from' => ['required', 'date'],
            'trainings.created.*.date_to' => ['required', 'date'],
            'trainings.created.*.type' => ['nullable', 'string', 'max:100'],

            'trainings.updated' => ['sometimes', 'array'],
            'trainings.updated.*.pmid' => ['required', 'integer'],
            'trainings.updated.*.training_name' => ['sometimes', 'string', 'max:255'],
            'trainings.updated.*.dates' => ['sometimes', 'required', 'string', 'max:100'],
            'trainings.updated.*.num_hours' => ['sometimes', 'required', 'numeric'],
            'trainings.updated.*.conductor' => ['sometimes', 'required', 'string', 'max:255'],
            'trainings.updated.*.date_from' => ['sometimes', 'required', 'date'],
            'trainings.updated.*.date_to' => ['sometimes', 'required', 'date'],
            'trainings.updated.*.type' => ['sometimes', 'nullable', 'string', 'max:100'],

            'trainings.deleted' => ['sometimes', 'array'],
            'trainings.deleted.*' => ['required', 'integer'],
        ];
    }
}
