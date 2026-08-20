<?php

namespace Tests\Feature\PersonalInfo;

use App\Models\PersonalInfo;
use App\Services\PersonalInfoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DeletePersonalInfoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_deletes_personal_info_and_all_related_records(): void
    {
        $service = app(PersonalInfoService::class);

        $created = $service->create([
            'surname' => 'DeleteTestSurname',
            'firstname' => 'John',
            'sex' => 'Male',
            'civil_status' => 'Single',
            'birthdate' => '1990-01-01',
            'personal_addt' => [
                'email_add' => 'delete.test@example.com',
                'gender' => 'Male',
            ],

            'children' => [
                [
                    'child_name' => 'Child To Delete',
                    'birthdate' => '2015-05-10',
                ],
            ],
            'education' => [
                [
                    'school' => 'Delete University',
                    'degree' => 'BS Computer Science',
                ],
            ],
            'civil_service' => [
                [
                    'service' => 'CS Professional',
                ],
            ],
            'experience' => [
                [
                    'position' => 'Software Engineer',
                    'company' => 'Delete Tech',
                ],
            ],
            'ngo' => [
                [
                    'org_name' => 'Delete NGO',
                ],
            ],
            'non_academic' => [
                [
                    'non_academic_name' => 'Delete Award',
                ],
            ],
            'organization' => [
                [
                    'org_name' => 'Delete Club',
                ],
            ],
            'references' => [
                [
                    'name' => 'Delete Reference',
                    'tel_no' => '09123456789',
                ],
            ],
            'skills_list' => [
                [
                    'skill_name' => 'PHP',
                ],
            ],
            'trainings' => [
                [
                    'training_name' => 'Delete Training',
                ],
            ],
        ]);

        $controlNo = $created->ControlNo;

        // Verify all 13 tables have records before deletion
        $this->assertDatabaseHas('xPersonal', ['ControlNo' => $controlNo]);
        $this->assertDatabaseHas('xPersonalAddt', ['ControlNo' => $controlNo]);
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

        $result = $service->delete($created);

        $this->assertTrue($result);

        // Verify all 13 tables are cleared after deletion
        $this->assertDatabaseMissing('xPersonal', ['ControlNo' => $controlNo]);
        $this->assertDatabaseMissing('xPersonalAddt', ['ControlNo' => $controlNo]);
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
        $service = app(PersonalInfoService::class);

        $created = $service->create([
            'surname' => 'HttpDeleteSurname',
            'firstname' => 'Jane',
            'sex' => 'Female',
            'civil_status' => 'Single',
            'birthdate' => '1992-02-02',
            'children' => [
                [
                    'child_name' => 'Child Http Delete',
                    'birthdate' => '2020-01-01',
                ],
            ],
        ]);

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
        $service = app(PersonalInfoService::class);

        $created = $service->create([
            'surname' => 'HttpPostDeleteSurname',
            'firstname' => 'Alex',
            'sex' => 'Male',
            'civil_status' => 'Single',
            'birthdate' => '1995-03-03',
            'education' => [
                [
                    'school' => 'Post Delete College',
                    'degree' => 'Associate',
                ],
            ],
        ]);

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

        $service = app(PersonalInfoService::class);
        $result = $service->delete($personalInfo);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('xPersonal', ['ControlNo' => $controlNo]);
    }

    public function test_it_aborts_deletion_when_control_no_is_blank(): void
    {
        $this->expectException(HttpException::class);

        $personalInfo = new PersonalInfo([
            'ControlNo' => '',
            'Surname' => 'BlankControlNo',
        ]);

        $service = app(PersonalInfoService::class);
        $service->delete($personalInfo);
    }
}
