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
use App\Services\ActivityLoggerService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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

    public function show(string $controlNo)
    {
        $data = [];

        foreach ($this->updateModels as $key => $modelClass) {
            if ($key === 'personal-info-additional') {
                continue;
            }

            $data[$key] = $modelClass::where('status', ApprovalStatus::Pending->value)
                ->where('ControlNo', $controlNo)
                ->get()
                ->map(function ($item) use ($key) {
                    $targetKey = $key;

                    if ($key === 'personal-info') {
                        if (in_array($item->col, (new PersonalInfoAdditional)->getFillable(), true)) {
                            $targetKey = 'personal-info-additional';
                        }

                        return [
                            'id' => $item->getKey(),
                            'control_no' => $item->ControlNo,
                            'type' => $item->type,
                            'col' => $item->col,
                            'label' => $item->label,
                            'dfrom' => $item->Dfrom,
                            'dto' => $item->Dto,
                            'status' => $item->status,
                            'session_id' => $item->sessionID,
                            'remarks' => $item->remarks,
                            'request_date' => $item->RequestDate,
                            'target' => $targetKey,
                        ];
                    }

                    $data = collect($item->only($item->getFillable()))
                        ->mapWithKeys(function ($value, $k) use ($key) {
                            $normalizedKey = Str::snake($k);

                            $replacements = [
                                'session_i_d' => 'session_id',
                                'controlno' => 'control_no',
                                'yeargraduated' => 'year_graduated',
                                'orgposition' => 'org_position',
                                'nohours' => 'no_hours',
                                'orgname' => 'org_name',
                                'datefrom' => 'date_from',
                                'dateto' => 'date_to',
                            ];

                            $normalizedKey = str_replace(array_keys($replacements), array_values($replacements), $normalizedKey);

                            if ($key === 'work-experience' && preg_match('/^w(from|to|position|company|salary|grade|status|gov)$/', $normalizedKey)) {
                                $normalizedKey = substr($normalizedKey, 1);
                            }

                            return [$normalizedKey => $value];
                        })
                        ->toArray();

                    $data['id'] = $item->getKey();
                    $data['target'] = $targetKey;

                    return $data;
                });
        }

        return response()->json($data);
    }

    public function approve(string $section, string|int $id)
    {
        if ($id === 'null' || ! is_numeric($id)) {
            abort(400, 'Invalid update record ID.');
        }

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

        $this->logPdsUpdateAction($section, $updateRecord, 'approved');

        return response()->json(['message' => 'Update approved successfully.']);
    }

    public function reject(Request $request, string $section, string|int $id)
    {
        if ($id === 'null' || ! is_numeric($id)) {
            abort(400, 'Invalid update record ID.');
        }

        $request->validate(['remarks' => 'nullable|string']);

        $updateModelClass = $this->updateModels[$section] ?? abort(404, 'Invalid section');
        $updateRecord = $updateModelClass::findOrFail($id);

        $updateRecord->update([
            'status' => ApprovalStatus::Rejected->value,
            'remarks' => $request->remarks,
        ]);

        $this->logPdsUpdateAction($section, $updateRecord, 'rejected', [
            'remarks' => $request->remarks,
        ]);

        return response()->json(['message' => 'Update rejected.']);
    }

    protected function logPdsUpdateAction(string $section, $record, string $action, array $extraProperties = []): void
    {
        $controlNo = $record->ControlNo ?? $record->Controlno ?? $record->controlno ?? null;
        $employee = $controlNo ? PersonalInfo::where('ControlNo', $controlNo)->first() : null;
        $subject = $employee?->getFullName() ?: ($controlNo ?: 'Unknown Employee');
        $actor = auth()->user()?->getFullName() ?? 'System User';
        $sectionTitle = Str::headline($section);

        $description = "User '{$actor}' {$action} PDS update request ({$sectionTitle}) for '{$subject}'.";

        ActivityLoggerService::logAction(
            logName: 'PDS Update',
            description: $description,
            subject: $record,
            properties: array_merge([
                'section' => $section,
                'control_no' => $controlNo,
            ], $extraProperties),
            event: $action
        );
    }

    public function getEmployeesWithPendingUpdates()
    {
        $controlNos = collect();
        $uniqueModels = array_unique(array_values($this->updateModels));

        foreach ($uniqueModels as $modelClass) {
            $nos = $modelClass::where('status', ApprovalStatus::Pending->value)
                ->distinct()
                ->pluck('ControlNo');

            $controlNos = $controlNos->merge($nos);
        }

        $uniqueControlNos = $controlNos->unique()->values();

        $employees = PersonalInfo::with('latestService')
            ->whereIn('ControlNo', $uniqueControlNos)
            ->get()
            ->map(function ($employee) {
                return [
                    'control_no' => $employee->ControlNo,
                    'fullname' => trim("{$employee->Surname}, {$employee->Firstname} {$employee->Middlename}"),
                    'designation' => $employee->latestService?->Designation,
                    'status' => $employee->latestService?->Status,
                ];
            });

        return response()->json($employees);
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
