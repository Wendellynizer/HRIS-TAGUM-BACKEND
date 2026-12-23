<?php

namespace Tests\Feature\PDS;

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use App\Services\PDSService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\PDSPayload;
use Tests\TestCase;

class UpdatePDSTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_updates_pds(): void
    {
        $this->actingAsSuperAdmin();

        $personalInfo = $this->createPersonalInfo();

        $response = $this->postJson(route('update', $personalInfo), [
            'surname' => 'UpdatedSurname',
            'firstname' => 'UpdatedFirstname',
            'personal_addt' => [
                'rhouse' => '123',
                'rstreet' => 'Main St',
                'email_add' => 'updated.email@example.org',
                'philsys_no' => '9876-5432-1098-7654',
                'pwd_id' => 'PWD-9876-5432',
            ],
        ]);

        $expectedAddress = '123 Main St ea, New Eleanora, Robinmouth, Arizona';

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Personal Data Sheet updated successfully.')
            ->assertJsonPath('data.surname', 'UpdatedSurname')
            ->assertJsonPath('data.firstname', 'UpdatedFirstname')
            ->assertJsonPath('data.address', $expectedAddress)
            ->assertJsonPath('data.personal_addt.philsys_no', '9876-5432-1098-7654')
            ->assertJsonPath('data.personal_addt.pwd_id', 'PWD-9876-5432');

        $this->assertDatabaseHas('xPersonal', [
            'ControlNo' => $personalInfo->ControlNo,
            'Surname' => 'UpdatedSurname',
            'Firstname' => 'UpdatedFirstname',
            'Address' => $expectedAddress,
        ]);

        $this->assertDatabaseHas('xPersonalAddt', [
            'ControlNo' => $personalInfo->ControlNo,
            'Rhouse' => '123',
            'Rstreet' => 'Main St',
            'EmailAdd' => 'updated.email@example.org',
            'PhilSysNo' => '9876-5432-1098-7654',
            'pwd_id' => 'PWD-9876-5432',
        ]);
    }

    public function test_it_updates_and_deletes_pwd(): void
    {
        $this->actingAsSuperAdmin();

        $personalInfo = $this->createPersonalInfo();

        $this->postJson(route('update', $personalInfo), [
            'pwd' => [
                'chronic' => 0,
                'psychosocial' => 1,
                'orthopedic' => 0,
                'communication' => 0,
                'learning' => 0,
                'mental' => 0,
                'visual' => 0,
            ],
        ])->assertOk();

        $this->assertDatabaseHas('xPWD', [
            'Controlno' => $personalInfo->ControlNo,
            'chronic' => 0,
            'Psychosocial' => 1,
            'Visual' => 0,
        ]);

        $this->postJson(route('update', $personalInfo), [
            'personal_addt' => [
                'pwd' => 'NO',
            ],
        ])->assertOk();

        $this->assertDatabaseMissing('xPWD', [
            'Controlno' => $personalInfo->ControlNo,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $seedItems
     * @param  array<string, mixed>  $createdItem
     * @param  array<string, mixed>  $updatedFields
     * @param  array<string, mixed>  $expectedCreatedRow
     * @param  array<string, mixed>  $expectedUpdatedRow
     */
    #[DataProvider('hasManySyncProvider')]
    public function test_it_syncs_has_many(
        string $section,
        string $relation,
        string $pkKey,
        string $dbPkColumn,
        string $table,
        array $seedItems,
        array $createdItem,
        array $updatedFields,
        array $expectedCreatedRow,
        array $expectedUpdatedRow,
    ): void {
        $this->actingAsSuperAdmin();

        $personalInfo = $this->createPersonalInfo([$section => $seedItems]);
        $existing = $personalInfo->{$relation}()->orderBy($dbPkColumn)->get();

        $keepId = $existing[0]->{$dbPkColumn};
        $deleteId = $existing[1]->{$dbPkColumn};

        $response = $this->postJson(route('update', $personalInfo), [
            $section => [
                'created' => [$createdItem],
                'updated' => [[
                    $pkKey => $keepId,
                    ...$updatedFields,
                ]],
                'deleted' => [$deleteId],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas($table, $expectedCreatedRow);
        $this->assertDatabaseHas($table, [
            $dbPkColumn => $keepId,
            ...$expectedUpdatedRow,
        ]);
        $this->assertDatabaseMissing($table, [
            $dbPkColumn => $deleteId,
        ]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function hasManySyncProvider(): array
    {
        return [
            'ngo' => [
                'section' => 'ngo',
                'relation' => 'ngos',
                'pkKey' => 'id',
                'dbPkColumn' => 'ID',
                'table' => 'xNGO',
                'seedItems' => [
                    [
                        'org_name' => 'Seed NGO One',
                        'date_from' => '2020-01-01',
                        'date_to' => '2021-01-01',
                        'no_hours' => 10,
                        'org_position' => 'Member',
                    ],
                    [
                        'org_name' => 'Seed NGO Two',
                        'date_from' => '2021-01-01',
                        'date_to' => '2022-01-01',
                        'no_hours' => 20,
                        'org_position' => 'Volunteer',
                    ],
                ],
                'createdItem' => [
                    'org_name' => 'Created NGO',
                    'date_from' => '2023-01-01',
                    'date_to' => '2023-12-31',
                    'no_hours' => 40,
                    'org_position' => 'Lead',
                ],
                'updatedFields' => [
                    'org_name' => 'Updated NGO One',
                ],
                'expectedCreatedRow' => ['OrgName' => 'Created NGO'],
                'expectedUpdatedRow' => ['OrgName' => 'Updated NGO One'],
            ],
            'non_academic' => [
                'section' => 'non_academic',
                'relation' => 'nonAcademics',
                'pkKey' => 'id',
                'dbPkColumn' => 'ID',
                'table' => 'xNonAcademic',
                'seedItems' => [
                    ['non_academic_name' => 'Seed Award One'],
                    ['non_academic_name' => 'Seed Award Two'],
                ],
                'createdItem' => ['non_academic_name' => 'Created Award'],
                'updatedFields' => ['non_academic_name' => 'Updated Award One'],
                'expectedCreatedRow' => ['NonAcademic' => 'Created Award'],
                'expectedUpdatedRow' => ['NonAcademic' => 'Updated Award One'],
            ],
            'organization' => [
                'section' => 'organization',
                'relation' => 'organizations',
                'pkKey' => 'id',
                'dbPkColumn' => 'ID',
                'table' => 'xOrganization',
                'seedItems' => [
                    ['org_name' => 'Seed Org One'],
                    ['org_name' => 'Seed Org Two'],
                ],
                'createdItem' => ['org_name' => 'Created Org'],
                'updatedFields' => ['org_name' => 'Updated Org One'],
                'expectedCreatedRow' => ['Organization' => 'Created Org'],
                'expectedUpdatedRow' => ['Organization' => 'Updated Org One'],
            ],
            'references' => [
                'section' => 'references',
                'relation' => 'references',
                'pkKey' => 'pmid',
                'dbPkColumn' => 'PMID',
                'table' => 'xReference',
                'seedItems' => [
                    [
                        'name' => 'Seed Ref One',
                        'address' => '100 First St',
                        'tel_no' => '111-1111',
                    ],
                    [
                        'name' => 'Seed Ref Two',
                        'address' => '200 Second St',
                        'tel_no' => '222-2222',
                    ],
                ],
                'createdItem' => [
                    'name' => 'Created Ref',
                    'address' => '300 Third St',
                    'tel_no' => '333-3333',
                ],
                'updatedFields' => [
                    'name' => 'Updated Ref One',
                ],
                'expectedCreatedRow' => ['Names' => 'Created Ref'],
                'expectedUpdatedRow' => ['Names' => 'Updated Ref One'],
            ],
            'skills_list' => [
                'section' => 'skills_list',
                'relation' => 'skills',
                'pkKey' => 'id',
                'dbPkColumn' => 'ID',
                'table' => 'xSkills',
                'seedItems' => [
                    ['skill_name' => 'Seed Skill One'],
                    ['skill_name' => 'Seed Skill Two'],
                ],
                'createdItem' => ['skill_name' => 'Created Skill'],
                'updatedFields' => ['skill_name' => 'Updated Skill One'],
                'expectedCreatedRow' => ['Skills' => 'Created Skill'],
                'expectedUpdatedRow' => ['Skills' => 'Updated Skill One'],
            ],
            'trainings' => [
                'section' => 'trainings',
                'relation' => 'trainings',
                'pkKey' => 'pmid',
                'dbPkColumn' => 'PMID',
                'table' => 'xTrainings',
                'seedItems' => [
                    [
                        'training_name' => 'Seed Training One',
                        'dates' => '2022-01-01',
                        'num_hours' => 8,
                        'conductor' => 'CSC',
                        'date_from' => '2022-01-01',
                        'date_to' => '2022-01-01',
                        'type' => 'Technical',
                    ],
                    [
                        'training_name' => 'Seed Training Two',
                        'dates' => '2022-02-01',
                        'num_hours' => 16,
                        'conductor' => 'CSC',
                        'date_from' => '2022-02-01',
                        'date_to' => '2022-02-02',
                        'type' => 'Technical',
                    ],
                ],
                'createdItem' => [
                    'training_name' => 'Created Training',
                    'dates' => '2024-01-01',
                    'num_hours' => 24,
                    'conductor' => 'DICT',
                    'date_from' => '2024-01-01',
                    'date_to' => '2024-01-03',
                    'type' => 'Managerial',
                ],
                'updatedFields' => [
                    'training_name' => 'Updated Training One',
                ],
                'expectedCreatedRow' => ['Training' => 'Created Training'],
                'expectedUpdatedRow' => ['Training' => 'Updated Training One'],
            ],
        ];
    }

    public function test_it_rejects_foreign_has_many_records(): void
    {
        $this->actingAsSuperAdmin();

        $first = $this->createPersonalInfo();
        $second = $this->createPersonalInfo();

        $foreignOrgId = $second->organizations()->firstOrFail()->ID;

        $this->postJson(route('update', $first), [
            'organization' => [
                'updated' => [[
                    'id' => $foreignOrgId,
                    'org_name' => 'Hijacked Org',
                ]],
            ],
        ])->assertForbidden();

        $this->postJson(route('update', $first), [
            'organization' => [
                'deleted' => [$foreignOrgId],
            ],
        ])->assertForbidden();
    }

    public function test_it_rejects_empty_required_fields(): void
    {
        $this->actingAsSuperAdmin();

        $personalInfo = $this->createPersonalInfo();

        $response = $this->postJson(route('update', $personalInfo), [
            'surname' => '',
            'firstname' => '',
            'sex' => '',
            'civil_status' => '',
            'birthdate' => '',
            'q1' => '',
        ]);

        $response->assertUnprocessable()
            ->assertOnlyJsonValidationErrors([
                'surname',
                'firstname',
                'sex',
                'civil_status',
                'birthdate',
                'q1',
            ]);
    }

    /**
     * @param  array<int, string>  $expectedErrors
     */
    #[DataProvider('incompleteHasManyProvider')]
    public function test_it_rejects_incomplete_has_many_fields(
        string $section,
        array $expectedErrors,
    ): void {
        $this->actingAsSuperAdmin();

        $personalInfo = $this->createPersonalInfo();

        $response = $this->postJson(route('update', $personalInfo), [
            $section => [
                'created' => [[]],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($expectedErrors);
    }

    /**
     * @return array<string, array{0: string, 1: array<int, string>}>
     */
    public static function incompleteHasManyProvider(): array
    {
        return [
            'ngo' => ['ngo', [
                'ngo.created.0.org_name',
                'ngo.created.0.date_from',
                'ngo.created.0.date_to',
                'ngo.created.0.no_hours',
                'ngo.created.0.org_position',
            ]],
            'non_academic' => ['non_academic', [
                'non_academic.created.0.non_academic_name',
            ]],
            'organization' => ['organization', [
                'organization.created.0.org_name',
            ]],
            'references' => ['references', [
                'references.created.0.name',
                'references.created.0.address',
            ]],
            'skills_list' => ['skills_list', [
                'skills_list.created.0.skill_name',
            ]],
            'trainings' => ['trainings', [
                'trainings.created.0.training_name',
                'trainings.created.0.dates',
                'trainings.created.0.num_hours',
                'trainings.created.0.conductor',
                'trainings.created.0.date_from',
                'trainings.created.0.date_to',
            ]],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createPersonalInfo(array $overrides = []): PersonalInfo
    {
        return app(PDSService::class)->createPDS(PDSPayload::make($overrides));
    }

    private function actingAsSuperAdmin(): void
    {
        $admin = HrisUser::factory()->make([
            'role' => UserType::SuperAdmin,
            'status' => UserStatus::Active,
        ]);

        Sanctum::actingAs($admin, ['*']);
    }
}
