<?php

namespace Tests\Fixtures;

class PDSPayload
{
    /**
     * Build a full PDS payload mirroring a database record, with optional overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function make(array $overrides = []): array
    {
        return self::merge(self::base(), $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private static function base(): array
    {
        return [
            'surname' => 'Kuphal',
            'firstname' => 'Rigoberto',
            'middlename' => 'Ward',
            'sex' => 'MALE',
            'civil_status' => 'SINGLE',
            'maidenname' => 'Kihn',
            'spouse_surname' => null,
            'spouse_occupation' => 'Mechanical Door Repairer',
            'tin_no' => '567-850-156-00000',
            'gsis_no' => '293868926437',
            'pagibig_no' => null,
            'sss_no' => null,
            'phealth_no' => null,
            'citizenship' => 'FILIPINO',
            'religion' => 'ROMAN CATHOLIC',
            'birthdate' => '2000-10-14 00:00:00',
            'birth_place' => 'Christiansenfort',
            'heights' => '1.6200000000000001',
            'weights' => '76.010000000000005',
            'blood_type' => 'B',
            'address' => "25478 Romaguera Brook Suite 540\nNew Willieton, NE 94545-5742",
            'tel_no' => '(042) 890-7174',
            'father_name' => 'Kuphal',
            'father_birth' => '2007-10-15',
            'mother_name' => 'Kuphal',
            'mother_birth' => '2023-10-11',
            'skills' => 'autem molestias placeat',
            'qualifications' => 'vitae temporibus laboriosam',
            'q1' => 'NO',
            'r1' => null,
            'q11' => 'NO',
            'r11' => null,
            'q2' => 'YES',
            'r2' => 'id et sit',
            'q22' => 'NO',
            'q3' => 'YES',
            'r3' => 'sint inventore esse',
            'q4' => 'NO',
            'r4' => null,
            'q5' => 'YES',
            'r5' => 'rem alias totam',
            'q6' => 'NO',
            'r6' => null,
            'q7' => 'YES',
            'r7' => 'fuga animi fuga',
            'tax' => '5432.46',
            'issued_at' => '1980-12-19',
            'issued_on' => '2006-06-08 00:00:00',
            'date_accomplished' => '2008-04-13 00:00:00',
            'profile_pic' => '',

            'personal_addt' => [
                'email_add' => 'otilia.connelly@example.org',
                'mobile_no' => '09135618594',
                'spouse_firstname' => 'Kris',
                'spouse_middlename' => 'Goyette',
                'spouse_employer' => null,
                'spouse_employer_address' => null,
                'spouse_telephone_no' => '(057) 020-7248',
                'father_firstname' => 'Christop',
                'father_middlename' => 'Ratke',
                'mother_firstname' => null,
                'mother_middlename' => null,
                'ip' => 'NO',
                'ipr' => null,
                'pwd' => 'YES',
                'pwdr' => '',
                'solo_p' => 'YES',
                'solo_pr' => '',
                'rhouse' => null,
                'rstreet' => null,
                'rsubdivision' => 'ea',
                'rbarangay' => 'New Eleanora',
                'rcity' => 'Robinmouth',
                'rprovince' => 'Arizona',
                'rregion' => 'NCR',
                'rzip' => '59281-6690',
                'phouse' => '3722',
                'pstreet' => 'Frami Parks',
                'psubdivision' => 'quia',
                'pbarangay' => 'Goyetteburgh',
                'pcity' => 'New Susan',
                'pprovince' => 'Maryland',
                'pregion' => 'NCR',
                'pzip' => '33823',
                'local' => '0',
                'localdetails' => '',
                'country' => '0',
                'countrydetails' => '',
                'date_filed' => '',
                'gender' => 'FEMALE',
                'citizenship_status' => '',
                'birth_country' => '',
                'philsys_no' => '1234-5678-9012-3456',
                'pwd_id' => 'PWD-1234-5678',
            ],

            'pwd' => [
                'chronic' => 1,
                'psychosocial' => 0,
                'orthopedic' => 0,
                'communication' => 0,
                'learning' => 0,
                'mental' => 0,
                'visual' => 1,
            ],

            'children' => [
                [
                    'child_name' => 'Ignatius Gleichner',
                    'birthdate' => '2021-07-17 00:00:00',
                ],
                [
                    'child_name' => 'Dr. Tavares Batz',
                    'birthdate' => '2022-07-06 00:00:00',
                ],
            ],

            'education' => [
                [
                    'education' => 'COLLEGE',
                    'school' => 'Gaylord, Konopelski and Pfannerstill',
                    'code' => '00155',
                    'degree' => 'BACHELOR OF SCIENCE IN CHEMICAL ENGINEERING',
                    'num_units' => null,
                    'year_level' => null,
                    'date_attended' => '1976-08-02',
                    'honors' => 'Minima minima eos voluptates occaecati quos tempora qui.',
                    'graduated' => 'YES',
                    'orders' => 1,
                ],
                [
                    'education' => 'COLLEGE',
                    'school' => 'Sanford-Pollich',
                    'code' => '00019',
                    'degree' => 'BACHELOR OF COMMUNITY HEALTH SERVICE',
                    'num_units' => null,
                    'year_level' => null,
                    'date_attended' => '1980-06-15',
                    'honors' => 'Eaque perferendis molestiae quae nisi vitae reprehenderit.',
                    'graduated' => 'YES',
                    'orders' => 2,
                ],
                [
                    'education' => 'ELEMENTARY',
                    'school' => 'Glover, Rogahn and Macejkovic',
                    'code' => '00577',
                    'degree' => 'DOCTOR IN THEOLOGY',
                    'num_units' => null,
                    'year_level' => 'ELEMENTARY',
                    'date_attended' => '2025-03-31',
                    'honors' => null,
                    'graduated' => 'YES',
                    'orders' => 8,
                ],
            ],

            'civil_service' => [
                [
                    'code' => '00024',
                    'service' => 'PRESIDENTIAL DECREE # 907 (HONOR GRADUATE)',
                    'dates' => '2014-01-11',
                    'rates' => 88.5,
                    'place' => 'South Scottystad',
                    'license_no' => 'LIC-04079',
                    'license_date' => '2026-11-09',
                ],
                [
                    'code' => '00052',
                    'service' => 'BUILDING WIRING ELECTRICIAN(THIRD CLASS)',
                    'dates' => '2006-11-30',
                    'rates' => 85.25,
                    'place' => 'Port Chaya',
                    'license_no' => 'LIC-95953',
                    'license_date' => '1996-01-21',
                ],
            ],

            'experience' => [
                [
                    'date_from' => '2020-01-01',
                    'date_to' => '2022-12-31',
                    'position' => 'Software Engineer',
                    'company' => 'Acme Corp',
                    'salary' => 50000.00,
                    'grade' => '15',
                    'status' => 'PERMANENT',
                    'is_government' => 'YES',
                ],
            ],

            'ngo' => [
                [
                    'org_name' => 'Marvin, Wiza and Mosciski',
                    'date_from' => '1990-05-04',
                    'date_to' => '1992-05-04',
                    'no_hours' => 120,
                    'org_position' => 'Clinical School Psychologist',
                ],
            ],

            'non_academic' => [
                [
                    'non_academic_name' => 'Best Employee Award',
                ],
            ],

            'organization' => [
                [
                    'org_name' => 'Roberts, Walsh and Miller',
                ],
                [
                    'org_name' => 'Stiedemann and Sons',
                ],
            ],

            'references' => [
                [
                    'name' => 'Pattie Hane III',
                    'address' => "489 Ryley Forges\nLake Leonville, MN 68696-6265",
                    'tel_no' => '(060) 839-5820',
                ],
            ],

            'skills_list' => [
                [
                    'skill_name' => 'vitae quaerat aut',
                ],
            ],

            'trainings' => [
                [
                    'training_name' => 'Eum nulla est.',
                    'dates' => null,
                    'num_hours' => '30.43',
                    'conductor' => 'Senger, Herman and Wehner',
                    'date_from' => '2023-03-01',
                    'date_to' => '2023-03-03',
                    'type' => 'ut',
                ],
                [
                    'training_name' => 'A et molestias.',
                    'dates' => '2001-08-27',
                    'num_hours' => 16,
                    'conductor' => 'Wintheiser-Wolff',
                    'date_from' => '2005-01-11',
                    'date_to' => '2005-01-15',
                    'type' => null,
                ],
                [
                    'training_name' => 'Omnis iste enim sint.',
                    'dates' => '2013-10-05',
                    'num_hours' => 24,
                    'conductor' => 'Haley-Bernier',
                    'date_from' => '2017-05-10',
                    'date_to' => '2022-12-15',
                    'type' => 'et',
                ],
            ],
        ];
    }

    /**
     * Deep-merge associative keys while replacing list arrays wholesale.
     *
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private static function merge(array $base, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            if (is_array($value) && ! array_is_list($value) && isset($base[$key]) && is_array($base[$key])) {
                $base[$key] = self::merge($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }
}
