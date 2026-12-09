<?php

namespace Tests\Feature\PDS;

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use App\Services\PDSService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\Fixtures\PDSPayload;
use Tests\TestCase;

class DeletePDSTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_deletes_personal_info_and_all_related_records(): void
    {
        $created = $this->createPersonalInfo();
        $controlNo = $created->ControlNo;

        // Verify all 13 tables have records before deletion
        $this->assertDatabaseHas('xPersonal', ['ControlNo' => $controlNo]);
        $this->assertDatabaseHas('xPersonalAddt', ['ControlNo' => $controlNo]);
        $this->assertDatabaseHas('xPWD', ['Controlno' => $controlNo]);
        $this->assertDatabaseHas('xChildren', ['ControlNo' => $controlNo]);
        $this->assertDatabaseHas('xEducation', ['ControlNo' => $controlNo]);
        $this->assertDatabaseHas('xCivilService', ['ControlNo' => $controlNo]);
        $this->assertDatabaseHas('xExperience', ['CONTROLNO' => $controlNo]);
        $this->assertDatabaseHas('xNGO', ['CONTROLNO' => $controlNo]);
        $this->assertDatabaseHas('xNonAcademic', ['ControlNo' => $controlNo]);
        $this->assertDatabaseHas('xOrganization', ['ControlNo' => $controlNo]);
        $this->assertDatabaseHas('xReference', ['ControlNo' => $controlNo]);
        $this->assertDatabaseHas('xSkills', ['ControlNo' => $controlNo]);
        $this->assertDatabaseHas('xTrainings', ['ControlNo' => $controlNo]);

        $result = app(PDSService::class)->delete($created);

        $this->assertTrue($result);

        // Verify all 13 tables are cleared after deletion
        $this->assertDatabaseMissing('xPersonal', ['ControlNo' => $controlNo]);
        $this->assertDatabaseMissing('xPersonalAddt', ['ControlNo' => $controlNo]);
        $this->assertDatabaseMissing('xPWD', ['Controlno' => $controlNo]);
        $this->assertDatabaseMissing('xChildren', ['ControlNo' => $controlNo]);
        $this->assertDatabaseMissing('xEducation', ['ControlNo' => $controlNo]);
        $this->assertDatabaseMissing('xCivilService', ['ControlNo' => $controlNo]);
        $this->assertDatabaseMissing('xExperience', ['CONTROLNO' => $controlNo]);
        $this->assertDatabaseMissing('xNGO', ['CONTROLNO' => $controlNo]);
        $this->assertDatabaseMissing('xNonAcademic', ['ControlNo' => $controlNo]);
        $this->assertDatabaseMissing('xOrganization', ['ControlNo' => $controlNo]);
        $this->assertDatabaseMissing('xReference', ['ControlNo' => $controlNo]);
        $this->assertDatabaseMissing('xSkills', ['ControlNo' => $controlNo]);
        $this->assertDatabaseMissing('xTrainings', ['ControlNo' => $controlNo]);
    }

    public function test_it_deletes_personal_info_via_http_delete_endpoint(): void
    {
        $this->actingAsSuperAdmin();

        $created = $this->createPersonalInfo(['surname' => 'HttpDeleteSurname']);
        $controlNo = $created->ControlNo;

        $response = $this->deleteJson(route('destroy', $created));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Personal information deleted successfully.',
                'data' => null,
                'errors' => null,
            ]);

        $this->assertDatabaseMissing('xPersonal', ['ControlNo' => $controlNo]);
        $this->assertDatabaseMissing('xChildren', ['ControlNo' => $controlNo]);
    }

    public function test_it_deletes_personal_info_via_http_post_delete_endpoint(): void
    {
        $this->actingAsSuperAdmin();

        $created = $this->createPersonalInfo(['surname' => 'HttpPostDeleteSurname']);
        $controlNo = $created->ControlNo;

        $response = $this->postJson(route('destroy.post', $created));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Personal information deleted successfully.',
                'data' => null,
                'errors' => null,
            ]);

        $this->assertDatabaseMissing('xPersonal', ['ControlNo' => $controlNo]);
        $this->assertDatabaseMissing('xEducation', ['ControlNo' => $controlNo]);
    }

    public function test_it_deletes_personal_info_without_any_related_records(): void
    {
        $controlNo = str_pad((string) (((int) PersonalInfo::max('ControlNo')) + 1), 6, '0', STR_PAD_LEFT);

        $personalInfo = PersonalInfo::create([
            'ControlNo' => $controlNo,
            'Surname' => 'Standalone',
            'Firstname' => 'Solo',
            'Sex' => 'Male',
            'CivilStatus' => 'Single',
            'BirthDate' => '1990-01-01',
        ]);

        $result = app(PDSService::class)->delete($personalInfo);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('xPersonal', ['ControlNo' => $controlNo]);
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
