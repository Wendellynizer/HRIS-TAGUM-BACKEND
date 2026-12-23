<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CivilStatus;
use App\Enums\Gender;
use App\Models\Barangay;
use App\Models\CivilService;
use App\Models\Education;
use App\Models\EmployeeStatus;
use App\Models\PersonalInfo;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PersonalInfo>
 */
class PersonalInfoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static $counter = null;

        if ($counter === null) {
            $currentMaxControlNo = (int) (PersonalInfo::query()->max('ControlNo') ?? 0);
            $counter = $currentMaxControlNo + 1;
        }

        $gender = $this->faker->randomElement(Gender::cases())->value;
        $familyLastName = $this->faker->lastName($gender);

        $rB = Barangay::with(['municipality.province.region'])->inRandomOrder()->first();
        $pB = Barangay::with(['municipality.province.region'])->inRandomOrder()->first();

        return [
            'ControlNo' => sprintf('%06d', $counter++),

            // xPersonal
            'Surname' => $familyLastName,
            'Firstname' => $this->faker->firstName(),
            'MIddlename' => $this->faker->lastName(),
            'Sex' => $gender,
            'CivilStatus' => $this->faker->randomElement(CivilStatus::cases())->value,
            'MaidenName' => $this->faker->optional()->lastName(),
            'SpouseName' => $this->faker->optional()->name(),
            'Occupation' => Str::limit($this->faker->jobTitle(), 50, ''),

            'TINNo' => $this->faker->optional()->numerify('###-###-###-00000'),
            'GSISNo' => $this->faker->optional()->numerify('############'),
            'PAGIBIGNo' => $this->faker->optional()->numerify('############'),
            'SSSNo' => $this->faker->optional()->numerify('############'),
            'PHEALTHNo' => $this->faker->optional()->numerify('############'),

            'Citizenship' => 'FILIPINO',
            'Religion' => 'ROMAN CATHOLIC',
            'BirthDate' => $this->faker->date(),
            'BirthPlace' => $this->faker->city(),

            'Heights' => $this->faker->randomFloat(2, 1.5, 2.0),
            'Weights' => $this->faker->randomFloat(2, 50, 100),
            'BloodType' => $this->faker->randomElement([
                'A',
                'B',
                'AB',
                'O',
            ]),

            'Address' => $this->faker->address(),
            'TelNo' => $this->faker->numerify('(0##) ###-####'),

            'FatherName' => $familyLastName,
            'FatherBirth' => $this->faker->date(),
            'MotherName' => $familyLastName,
            'MotherBirth' => $this->faker->date(),

            'Skills' => $this->faker->words(3, true),
            'Qualifications' => $this->faker->words(3, true),

            'Q1' => $q1 = $this->faker->randomElement(['YES', 'NO']),
            'R1' => $q1 === 'YES'
                ? $this->faker->words(3, true)
                : null,

            'Q11' => $q11 = $this->faker->randomElement(['YES', 'NO']),
            'R11' => $q11 === 'YES'
                ? $this->faker->words(3, true)
                : null,

            'Q2' => $q2 = $this->faker->randomElement(['YES', 'NO']),
            'R2' => $q2 === 'YES'
                ? $this->faker->words(3, true)
                : null,

            'Q22' => $this->faker->randomElement(['YES', 'NO']),

            'Q3' => $q3 = $this->faker->randomElement(['YES', 'NO']),
            'R3' => $q3 === 'YES'
                ? $this->faker->words(3, true)
                : null,

            'Q4' => $q4 = $this->faker->randomElement(['YES', 'NO']),
            'R4' => $q4 === 'YES'
                ? $this->faker->words(3, true)
                : null,

            'Q5' => $q5 = $this->faker->randomElement(['YES', 'NO']),
            'R5' => $q5 === 'YES'
                ? $this->faker->words(3, true)
                : null,

            'Q6' => $q6 = $this->faker->randomElement(['YES', 'NO']),
            'R6' => $q6 === 'YES'
                ? $this->faker->words(3, true)
                : null,

            'Q7' => $q7 = $this->faker->randomElement(['YES', 'NO']),
            'R7' => $q7 === 'YES'
                ? $this->faker->words(3, true)
                : null,

            'Tax' => $this->faker->randomFloat(2, 0, 10000),
            'IssuedAt' => $this->faker->date(),
            'IssuedOn' => $this->faker->date(),
            'DateAccom' => $this->faker->date(),
            'Pics' => '',
        ];
    }

    /**
     * Add randomly generated PDS-related records.
     */
    public function withRelations(): static
    {
        return $this->afterCreating(function (PersonalInfo $personalInfo): void {
            $controlNo = $personalInfo->ControlNo;

            /*
             * xPersonalAddt
             */
            if ($this->faker->boolean(70)) {
                $personalInfo->personalInfoAdditional()->create([
                    'ControlNo' => $controlNo,
                    'EmailAdd' => $this->faker->safeEmail(),
                    'CellphoneNo' => $this->faker->numerify('09#########'),

                    'SpouseFirstname' => $this->faker->optional()->firstName(),
                    'SpouseMiddlename' => $this->faker->optional()->lastName(),
                    'SpouseEmployer' => $this->faker->optional()->company(),
                    'SpouseEmpAddress' => $this->faker->optional()->address(),
                    'SpouseEmpTel' => $this->faker->optional()->numerify('(0##) ###-####'),

                    'FatherFirstname' => $this->faker->optional()->firstName('male'),
                    'FatherMiddlename' => $this->faker->optional()->lastName(),
                    'MotherFirstname' => $this->faker->optional()->firstName('female'),
                    'MotherMiddlename' => $this->faker->optional()->lastName(),

                    'IP' => $this->faker->randomElement(['YES', 'NO']),
                    'IPR' => $this->faker->optional()->word(),
                    'PWD' => $this->faker->randomElement(['YES', 'NO']),
                    'PWDR' => '',

                    'SoloP' => $this->faker->randomElement(['YES', 'NO']),
                    'SoloPR' => '',

                    'Rhouse' => $this->faker->optional()->buildingNumber(),
                    'Rstreet' => $this->faker->optional()->streetName(),
                    'Rsubdivision' => $this->faker->optional()->word(),
                    'Rregion' => $rB?->municipality?->province?->region?->region_name ?? 'NCR',
                    'Rbarangay' => $rB?->barangay_name ?? $this->faker->city(),
                    'Rcity' => $rB?->municipality?->municipality_name ?? $this->faker->city(),
                    'Rprovince' => $rB?->municipality?->province?->province_name ?? $this->faker->state(),
                    'Rzip' => $this->faker->postcode(),

                    'Pregion' => $pB?->municipality?->province?->region?->region_name ?? 'NCR',
                    'Phouse' => $this->faker->optional()->buildingNumber(),
                    'Pstreet' => $this->faker->optional()->streetName(),
                    'Psubdivision' => $this->faker->optional()->word(),
                    'Pbarangay' => $pB?->barangay_name ?? $this->faker->city(),
                    'Pcity' => $pB?->municipality?->municipality_name ?? $this->faker->city(),
                    'Pprovince' => $pB?->municipality?->province?->province_name ?? $this->faker->state(),
                    'Pzip' => $this->faker->postcode(),

                    'local' => '',
                    'localdetails' => '',
                    'country' => '',
                    'countrydetails' => '',

                    'datefiled' => '',
                    'gender' => $this->faker->optional()->randomElement([
                        'WOMAN',
                        'FEMALE',
                        'GAY',
                        'LESBIAN',
                    ]),
                    'citizenshipStatus' => '',
                    'birthcountry' => '',
                    'PhilSysNo' => $this->faker->optional()->numerify('####-####-####-####'),
                    'pwd_id' => $this->faker->optional()->bothify('PWD-####-####'),
                ]);
            }

            /*
             * xChildren
             */
            if ($this->faker->boolean(60)) {
                $children = [];

                for ($i = 0; $i < $this->faker->numberBetween(1, 3); $i++) {
                    $children[] = [
                        'ControlNo' => $controlNo,
                        'ChildName' => $this->faker->name(),
                        'BirthDate' => $this->faker->date(),
                    ];
                }

                $personalInfo->children()->createMany($children);
            }

            /*
             * xEducation
             */
            if ($this->faker->boolean(80)) {
                $education = [];

                for ($i = 0; $i < $this->faker->numberBetween(1, 4); $i++) {
                    $dbEd = Education::inRandomOrder()->first();

                    $graduated = $this->faker->randomElement(['YES', 'NO']);
                    $level = $this->faker->randomElement(['ELEMENTARY', 'SECONDARY', 'COLLEGE', 'GRADUATE']);

                    $numUnits = null;
                    if ($graduated === 'NO' && $level === 'COLLEGE') {
                        $numUnits = $this->faker->numberBetween(20, 200);
                    }

                    $yearLevel = null;
                    if ($level !== 'COLLEGE') {
                        $yearLevel = $level;
                    }

                    $education[] = [
                        'ControlNo' => $controlNo,
                        'Education' => $level,
                        'School' => $this->faker->company(),
                        'Codes' => $dbEd?->Codes,
                        'Degree' => $dbEd?->Descriptions,
                        'DateAttend' => $this->faker->optional()->date(),
                        'Honors' => $this->faker->optional()->sentence(),
                        'Graduated' => $graduated,
                        'NumUnits' => $numUnits,
                        'YearLevel' => $yearLevel,
                        'Orders' => $this->faker->optional()->numberBetween(1, 10),
                    ];
                }

                $personalInfo->educations()->createMany($education);
            }

            /*
             * xCivilService
             */
            if ($this->faker->boolean(50)) {
                $civilServices = [];

                for ($i = 0; $i < $this->faker->numberBetween(1, 2); $i++) {
                    $dbCs = CivilService::inRandomOrder()->first();

                    $civilServices[] = [
                        'ControlNo' => $controlNo,
                        'Codes' => $dbCs?->Codes,
                        'CivilServe' => $dbCs?->Descriptions,
                        'Dates' => $this->faker->date(),
                        'Rates' => $this->faker->optional()->randomFloat(2, 1, 100),
                        'Place' => $this->faker->city(),
                        'LNumber' => $this->faker->optional()->numerify('LIC-#####'),
                        'LDate' => $this->faker->optional()->date(),
                    ];
                }

                $personalInfo->civilServices()->createMany($civilServices);
            }

            /*
             * xExperience
             */
            if ($this->faker->boolean(70)) {
                $experiences = [];

                for ($i = 0; $i < $this->faker->numberBetween(1, 4); $i++) {
                    $experiences[] = [
                        'CONTROLNO' => $controlNo,
                        'WFrom' => $this->faker->date(),
                        'WTo' => $this->faker->optional()->date(),
                        'WPosition' => $this->faker->jobTitle(),
                        'WCompany' => $this->faker->company(),
                        'WSalary' => $this->faker->randomFloat(2, 15000, 100000),
                        'WGrade' => $this->faker->optional()->word(),
                        'Status' => EmployeeStatus::inRandomOrder()->first()?->Descriptions,
                        'WGov' => $this->faker->randomElement([
                            'YES',
                            'NO',
                        ]),
                    ];
                }

                $personalInfo->workExperiences()->createMany($experiences);
            }

            /*
             * xNGO
             */
            if ($this->faker->boolean(40)) {
                $ngos = [];

                for ($i = 0; $i < $this->faker->numberBetween(1, 2); $i++) {
                    $ngos[] = [
                        'CONTROLNO' => $controlNo,
                        'OrgName' => $this->faker->company(),
                        'DateFrom' => $this->faker->optional()->date(),
                        'DateTo' => $this->faker->optional()->date(),
                        'NoHours' => $this->faker->optional()->randomFloat(2, 1, 100),
                        'OrgPosition' => $this->faker->optional()->jobTitle(),
                    ];
                }

                $personalInfo->ngos()->createMany($ngos);
            }

            /*
             * xOrganization
             */
            if ($this->faker->boolean(50)) {
                $organizations = [];

                for ($i = 0; $i < $this->faker->numberBetween(1, 3); $i++) {
                    $organizations[] = [
                        'ControlNo' => $controlNo,
                        'Organization' => $this->faker->company(),
                    ];
                }

                $personalInfo->organizations()->createMany($organizations);
            }

            /*
             * xTrainings
             */
            if ($this->faker->boolean(60)) {
                $trainings = [];

                for ($i = 0; $i < $this->faker->numberBetween(1, 4); $i++) {
                    $trainings[] = [
                        'ControlNo' => $controlNo,
                        'Training' => $this->faker->sentence(3),
                        'Dates' => $this->faker->optional()->date(),
                        'NumHours' => $this->faker->optional()->randomFloat(2, 1, 40),
                        'Conductor' => $this->faker->company(),
                        'DateFrom' => $this->faker->optional()->date(),
                        'DateTo' => $this->faker->optional()->date(),
                        'type' => $this->faker->optional()->word(),
                    ];
                }

                $personalInfo->trainings()->createMany($trainings);
            }

            /*
             * xSkills
             */
            if ($this->faker->boolean(60)) {
                $skills = [];

                for ($i = 0; $i < $this->faker->numberBetween(1, 3); $i++) {
                    $skills[] = [
                        'ControlNo' => $controlNo,
                        'Skills' => $this->faker->words(3, true),
                    ];
                }

                $personalInfo->skills()->createMany($skills);
            }

            /*
             * xNonAcademic
             */
            if ($this->faker->boolean(30)) {
                $nonAcademics = [];

                for ($i = 0; $i < $this->faker->numberBetween(1, 2); $i++) {
                    $nonAcademics[] = [
                        'ControlNo' => $controlNo,
                        'NonAcademic' => $this->faker->sentence(3),
                    ];
                }

                $personalInfo->nonAcademics()->createMany($nonAcademics);
            }

            /*
             * xPersonalDiversity
             */
            if ($this->faker->boolean(50)) {
                $personalInfo->personalDiversity()->create([
                    'controlno' => $controlNo,
                    'Religion' => $this->faker->optional()->word(),
                    'ethnicity' => $this->faker->optional()->word(),
                    'indigenousGroup' => $this->faker->optional()->word(),
                    'PWD' => $this->faker->optional()->randomElement([
                        'YES',
                        'NO',
                    ]),
                    'SoloParent' => $this->faker->randomElement([
                        0,
                        1,
                    ]),
                ]);
            }

            /*
             * xReference
             */
            if ($this->faker->boolean(50)) {
                $references = [];

                for ($i = 0; $i < $this->faker->numberBetween(1, 3); $i++) {
                    $references[] = [
                        'ControlNo' => $controlNo,
                        'Names' => $this->faker->name(),
                        'Address' => $this->faker->address(),
                        'TelNo' => $this->faker->numerify('(0##) ###-####'),
                    ];
                }

                $personalInfo->references()->createMany($references);
            }
        });
    }
}
