<?php

namespace App\Http\Controllers\PDS;

use App\Enums\ApprovalStatus;
use App\Http\Controllers\Controller;
use App\Models\Children;
use App\Models\EmployeeCivilService;
use App\Models\EmployeeEducation;
use App\Models\NGO;
use App\Models\NonAcademic;
use App\Models\Organization;
use App\Models\PDSUpdate\ChildUpdate;
use App\Models\PDSUpdate\CivilServiceUpdate;
use App\Models\PDSUpdate\EducationUpdate;
use App\Models\PDSUpdate\NonAcademicUpdate;
use App\Models\PDSUpdate\OrganizationUpdate;
use App\Models\PDSUpdate\PersonalInfoUpdate;
use App\Models\PDSUpdate\PicUpdate;
use App\Models\PDSUpdate\ReferenceUpdate;
use App\Models\PDSUpdate\SkillUpdate;
use App\Models\PDSUpdate\TrainingUpdate;
use App\Models\PDSUpdate\VoluntaryUpdate;
use App\Models\PDSUpdate\WorkExperienceUpdate;
use App\Models\PersonalInfo;
use App\Models\PersonalInfoAdditional;
use App\Models\Reference;
use App\Models\Skill;
use App\Models\Training;
use App\Models\WorkExperience;
use Illuminate\Http\Request;

class PDSUpdateController extends Controller
{
    /**
     * Map section names to their corresponding Update Models
     */
    protected array $updateModels = [
        'personal-info' => PersonalInfoUpdate::class,
        'personal-info-additional' => PersonalInfoUpdate::class,
        'children' => ChildUpdate::class,
        'civil-service' => CivilServiceUpdate::class,
        'education' => EducationUpdate::class,
        'non-academic' => NonAcademicUpdate::class,
        'organization' => OrganizationUpdate::class,
        'pic' => PicUpdate::class,
        'reference' => ReferenceUpdate::class,
        'skills' => SkillUpdate::class,
        'training' => TrainingUpdate::class,
        'voluntary' => VoluntaryUpdate::class,
        'work-experience' => WorkExperienceUpdate::class,
    ];

    /**
     * Map section names to their corresponding Target Models
     */
    protected array $targetModels = [
        'personal-info' => PersonalInfo::class,
        'personal-info-additional' => PersonalInfoAdditional::class,
        'children' => Children::class,
        'civil-service' => EmployeeCivilService::class,
        'education' => EmployeeEducation::class,
        'non-academic' => NonAcademic::class,
        'organization' => Organization::class,
        'pic' => null, // Handled specifically
        'reference' => Reference::class,
        'skills' => Skill::class,
        'training' => Training::class,
        'voluntary' => NGO::class,
        'work-experience' => WorkExperience::class,
    ];

    public function show(string $employee)
    {
        $data = [];

        foreach ($this->updateModels as $key => $modelClass) {
            if ($key === 'personal-info-additional') {
                continue;
            }

            $data[$key] = $modelClass::where('status', ApprovalStatus::Pending->value)
                ->where('ControlNo', $employee)
                ->get()
                ->each(function ($item) use ($key) {
                    $targetKey = $key;
                    if ($key === 'personal-info' && in_array($item->col, (new PersonalInfoAdditional)->getFillable(), true)) {
                        $targetKey = 'personal-info-additional';
                    }
                    $item->setAttribute('target', $targetKey);
                });
        }

        return response()->json($data);
    }

    public function approve(string $section, int $id)
    {
        $updateModelClass = $this->updateModels[$section] ?? abort(404, 'Invalid section');
        $updateRecord = $updateModelClass::findOrFail($id);

        if ($section === 'personal-info' || $section === 'personal-info-additional') {
            $this->approvePersonalInfo($updateRecord);
        } elseif ($section === 'pic') {
            $this->approveProfilePicture($updateRecord);
        } else {
            $this->insertApprovedRecord($section, $updateRecord);
        }

        $updateRecord->update(['status' => ApprovalStatus::Accepted->value]);

        return response()->json(['message' => 'Update approved successfully.']);
    }

    public function reject(Request $request, string $section, int $id)
    {
        $request->validate(['remarks' => 'nullable|string']);

        $updateModelClass = $this->updateModels[$section] ?? abort(404, 'Invalid section');
        $updateRecord = $updateModelClass::findOrFail($id);

        $updateRecord->update([
            'status' => ApprovalStatus::Rejected->value,
            'remarks' => $request->remarks,
        ]);

        return response()->json(['message' => 'Update rejected.']);
    }

    protected function approvePersonalInfo(PersonalInfoUpdate $record): void
    {
        $isAdditional = in_array($record->col, (new PersonalInfoAdditional)->getFillable(), true);

        $target = $isAdditional
            ? PersonalInfoAdditional::where('ControlNo', $record->ControlNo)->firstOrFail()
            : PersonalInfo::where('ControlNo', $record->ControlNo)->firstOrFail();

        $target->update([$record->col => $record->Dto]);
    }

    protected function approveProfilePicture(PicUpdate $record): void
    {
        $employee = PersonalInfo::where('ControlNo', $record->controlno ?? $record->ControlNo)->firstOrFail();
        $employee->update(['Pics' => $record->img]);
    }

    protected function insertApprovedRecord(string $section, $record): void
    {
        $targetModelClass = $this->targetModels[$section] ?? null;
        abort_if(! $targetModelClass, 500, "No target model configured for section: {$section}");

        $targetRecord = new $targetModelClass;
        $updateAttributes = array_change_key_case($record->getAttributes(), CASE_LOWER);

        // Map fillable attributes ignoring case differences
        foreach ($targetRecord->getFillable() as $fillableCol) {
            $lowerCol = strtolower($fillableCol);

            if (array_key_exists($lowerCol, $updateAttributes)) {
                $targetRecord->{$fillableCol} = $updateAttributes[$lowerCol];
            }
        }

        $targetRecord->save();
    }
}
