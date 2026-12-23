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

class StorePDSTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_creates_a_personal_data_sheet(): void
    {
        $this->actingAsSuperAdmin();

        $data = PDSPayload::make();

        $response = $this->postJson(route('store'), $data);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Personal Data Sheet created successfully.')
            ->assertJsonPath('data.surname', 'Kuphal')
            ->assertJsonPath('data.firstname', 'Rigoberto')
            ->assertJsonPath('data.address', 'ea, New Eleanora, Robinmouth, Arizona')
            ->assertJsonPath('data.personal_addt.philsys_no', '1234-5678-9012-3456')
            ->assertJsonPath('data.personal_addt.pwd_id', 'PWD-1234-5678');

        $controlNo = $response->json('data.control_no');
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $controlNo);

        $this->assertDatabaseHas('xPersonal', [
            'ControlNo' => $controlNo,
            'Surname' => 'Kuphal',
            'Firstname' => 'Rigoberto',
            'Address' => 'ea, New Eleanora, Robinmouth, Arizona',
        ]);

        $this->assertDatabaseHas('xPersonalAddt', [
            'ControlNo' => $controlNo,
            'EmailAdd' => 'otilia.connelly@example.org',
            'PhilSysNo' => '1234-5678-9012-3456',
            'pwd_id' => 'PWD-1234-5678',
        ]);

        $this->assertDatabaseHas('xPWD', [
            'Controlno' => $controlNo,
            'chronic' => 1,
            'Visual' => 1,
        ]);

        $this->assertDatabaseHas('xChildren', [
            'ControlNo' => $controlNo,
            'ChildName' => 'Ignatius Gleichner',
        ]);

        $this->assertDatabaseHas('xEducation', [
            'ControlNo' => $controlNo,
            'School' => 'Gaylord, Konopelski and Pfannerstill',
        ]);

        $this->assertDatabaseHas('xCivilService', [
            'ControlNo' => $controlNo,
            'Codes' => '00024',
        ]);

        $this->assertDatabaseHas('xExperience', [
            'CONTROLNO' => $controlNo,
            'WPosition' => 'Software Engineer',
        ]);

        $this->assertDatabaseHas('xNGO', [
            'CONTROLNO' => $controlNo,
            'OrgName' => 'Marvin, Wiza and Mosciski',
        ]);

        $this->assertDatabaseHas('xNonAcademic', [
            'ControlNo' => $controlNo,
            'NonAcademic' => 'Best Employee Award',
        ]);

        $this->assertDatabaseHas('xOrganization', [
            'ControlNo' => $controlNo,
            'Organization' => 'Roberts, Walsh and Miller',
        ]);

        $this->assertDatabaseHas('xReference', [
            'ControlNo' => $controlNo,
            'Names' => 'Pattie Hane III',
        ]);

        $this->assertDatabaseHas('xSkills', [
            'ControlNo' => $controlNo,
            'Skills' => 'vitae quaerat aut',
        ]);

        $this->assertDatabaseHas('xTrainings', [
            'ControlNo' => $controlNo,
            'Training' => 'Eum nulla est.',
        ]);
    }

    public function test_it_increments_control_no_on_creation(): void
    {
        $data = PDSPayload::make();

        $firstPersonalInfo = app(PDSService::class)->createPDS($data);
        $secondPersonalInfo = app(PDSService::class)->createPDS($data);

        $this->assertNotSame($firstPersonalInfo->ControlNo, $secondPersonalInfo->ControlNo);
    }

    public function test_it_rejects_missing_required_fields(): void
    {
        $this->actingAsSuperAdmin();

        $countBefore = PersonalInfo::count();

        $response = $this->postJson(route('store'), []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'surname',
                'firstname',
                'sex',
                'civil_status',
                'citizenship',
                'birthdate',
                'q1',
                'q11',
                'q2',
                'q22',
                'q3',
                'q4',
                'q5',
                'q6',
                'q7',
                'personal_addt',
                'personal_addt.rbarangay',
                'personal_addt.rcity',
                'personal_addt.rprovince',
                'personal_addt.rregion',
                'personal_addt.rzip',
                'personal_addt.pbarangay',
                'personal_addt.pcity',
                'personal_addt.pprovince',
                'personal_addt.pregion',
                'personal_addt.pzip',
            ]);

        $this->assertSame($countBefore, PersonalInfo::count());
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

        $countBefore = PersonalInfo::count();

        $emptySections = array_fill_keys(array_keys(self::incompleteHasManyProvider()), []);

        $data = PDSPayload::make([
            ...$emptySections,
            $section => [[]],
        ]);

        $response = $this->postJson(route('store'), $data);

        $response->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($expectedErrors);

        $this->assertSame($countBefore, PersonalInfo::count());
    }

    /**
     * @return array<string, array{0: string, 1: array<int, string>}>
     */
    public static function incompleteHasManyProvider(): array
    {
        return [
            'children' => ['children', [
                'children.0.child_name',
                'children.0.birthdate',
            ]],
            'education' => ['education', [
                'education.0.education',
                'education.0.school',
                'education.0.code',
                'education.0.degree',
                'education.0.date_attended',
                'education.0.graduated',
            ]],
            'civil_service' => ['civil_service', [
                'civil_service.0.code',
                'civil_service.0.service',
                'civil_service.0.dates',
                'civil_service.0.place',
            ]],
            'experience' => ['experience', [
                'experience.0.date_from',
                'experience.0.date_to',
                'experience.0.position',
                'experience.0.company',
                'experience.0.salary',
                'experience.0.status',
                'experience.0.is_government',
            ]],
            'ngo' => ['ngo', [
                'ngo.0.org_name',
                'ngo.0.date_from',
                'ngo.0.date_to',
                'ngo.0.no_hours',
                'ngo.0.org_position',
            ]],
            'non_academic' => ['non_academic', [
                'non_academic.0.non_academic_name',
            ]],
            'organization' => ['organization', [
                'organization.0.org_name',
            ]],
            'references' => ['references', [
                'references.0.name',
                'references.0.address',
            ]],
            'skills_list' => ['skills_list', [
                'skills_list.0.skill_name',
            ]],
            'trainings' => ['trainings', [
                'trainings.0.training_name',
                'trainings.0.num_hours',
                'trainings.0.conductor',
                'trainings.0.date_from',
                'trainings.0.date_to',
            ]],
        ];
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
