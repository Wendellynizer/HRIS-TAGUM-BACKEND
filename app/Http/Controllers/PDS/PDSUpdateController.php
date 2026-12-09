<?php

namespace App\Http\Controllers\PDS;

use App\Constants\Constants;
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
use App\Models\PDSUpdate\PDSUpdateHistory;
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
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PDSUpdateController extends Controller
{
    /**
     * Map section names to their corresponding Update Models
     */
    private array $updateModels = [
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
    private array $targetModels = [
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

    public function index(Request $request)
    {
        $perPage = max(1, min(100, $request->integer(
            'per_page',
            $request->integer('perPage', Constants::RECORDS_PER_PAGE)
        )));

        $pendingQuery = collect($this->updateModels)
            ->unique()
            ->map(fn($model) => $model::query()
                ->selectRaw('ControlNo as control_no, RequestDate as request_date')
                ->where('status', ApprovalStatus::Pending->value)
                ->whereNotNull('ControlNo'))
            ->reduce(fn($carry, $query) => $carry ? $carry->unionAll($query) : $query);

        $pendingStatsQuery = DB::query()
            ->fromSub($pendingQuery, 'pending_updates')
            ->selectRaw('control_no, MIN(request_date) as earliest_request_date, COUNT(*) as pending_count')
            ->groupBy('control_no');

        $today = Carbon::today();

        $employees = PersonalInfo::query()
            ->joinSub($pendingStatsQuery, 'pending_stats', 'xPersonal.ControlNo', '=', 'pending_stats.control_no')
            ->select([
                'xPersonal.ControlNo',
                'xPersonal.Surname',
                'xPersonal.Firstname',
                'xPersonal.MIddlename',
                'xPersonal.Pics',
                'pending_stats.earliest_request_date',
                'pending_stats.pending_count',
            ])
            ->with('latestService:xService.PMID,xService.ControlNo,xService.FromDate,xService.Office,xService.Designation,xService.Status')
            ->orderBy('xPersonal.Surname')
            ->orderBy('xPersonal.Firstname')
            ->orderBy('xPersonal.ControlNo')
            ->cursorPaginate($perPage);

        return response()->json([
            ...$employees->toArray(),
            'data' => $employees->getCollection()->map(function (PersonalInfo $employee) use ($today) {
                $earliestDate = $employee->earliest_request_date;
                $oldestRequestDate = $earliestDate !== null ? Carbon::parse($earliestDate) : null;

                return [
                    'control_no' => $employee->ControlNo,
                    'fullname' => trim("{$employee->Surname}, {$employee->Firstname} {$employee->MIddlename}"),
                    'profile_pic' => $employee->Pics ? Storage::disk('public')->url($employee->Pics) : null,
                    'office' => $employee->latestService?->Office,
                    'designation' => $employee->latestService?->Designation,
                    'status' => $employee->latestService?->Status,
                    'oldest_request_date' => $oldestRequestDate?->toDateString(),
                    'aging_in_days' => $oldestRequestDate !== null
                        ? max(0, (int) $oldestRequestDate->copy()->startOfDay()->diffInDays($today))
                        : null,
                    'pending_count' => (int) ($employee->pending_count ?? 0),
                ];
            })->values(),
        ]);
    }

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
                ->map(fn($item) => $this->formatUpdateItem($key, $item));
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

    public function history(Request $request)
    {
        // $controlNo = auth()->user()?->control_no;

        // if (! $controlNo) {
        //     return response()->json([]);
        // }

        $perPage = $request->integer('per_page', $request->integer('perPage', Constants::RECORDS_PER_PAGE));

        $history = PDSUpdateHistory::where('ControlNo', '016200')
            ->orderByDesc('ActionDate')
            ->orderByDesc('ID')
            ->simplePaginate($perPage);

        $tableModels = collect($this->updateModels)
            ->except('personal-info-additional')
            ->mapWithKeys(fn(string $modelClass, string $section) => [
                strtolower((new $modelClass)->getTable()) => [
                    'section' => $section,
                    'model' => $modelClass,
                ],
            ]);

        $recordsByTable = $history->getCollection()
            ->groupBy(fn(PDSUpdateHistory $entry) => strtolower((string) $entry->TableName))
            ->map(function ($entries, string $tableKey) use ($tableModels) {
                $modelClass = $tableModels[$tableKey]['model'] ?? null;
                $ids = $entries->pluck('TableID')->filter()->unique();

                return $modelClass && $ids->isNotEmpty()
                    ? $modelClass::findMany($ids)->keyBy(fn($record) => $record->getKey())
                    : collect();
            });

        $employeeControlNos = $recordsByTable
            ->flatten(1)
            ->map(fn($record) => $record->ControlNo ?? $record->Controlno ?? $record->controlno ?? null)
            ->filter()
            ->unique();

        $employees = $employeeControlNos->isNotEmpty()
            ? PersonalInfo::whereIn('ControlNo', $employeeControlNos)
            ->get(['ControlNo', 'Surname', 'Firstname', 'MIddlename'])
            ->keyBy('ControlNo')
            : collect();

        $history->through(function (PDSUpdateHistory $entry) use ($tableModels, $recordsByTable, $employees) {
            $tableKey = strtolower((string) $entry->TableName);
            $section = $tableModels[$tableKey]['section'] ?? null;
            $updateRecord = $recordsByTable[$tableKey][$entry->TableID] ?? null;
            $employeeControlNo = $updateRecord?->ControlNo ?? $updateRecord?->Controlno ?? $updateRecord?->controlno;
            $status = $updateRecord?->status;

            return [
                'id' => $entry->ID,
                'control_no' => $employeeControlNo,
                'employee_name' => $employeeControlNo ? $employees->get($employeeControlNo)?->name1 : null,
                'table_id' => $entry->TableID,
                'table_name' => $entry->TableName,
                'section' => $section,
                'request_date' => $updateRecord?->RequestDate,
                'action_date' => $entry->ActionDate,
                'status' => $status instanceof ApprovalStatus ? $status->value : $status,
                'remarks' => $updateRecord?->remarks,
                ...($updateRecord && $section
                    ? $this->extractHistoryUpdateData($section, $updateRecord)
                    : []),
            ];
        });

        return response()->json($history);
    }

    // TODO: improve performance
    public function getUpdatedEmployees(Request $request)
    {
        $userControlNo = $request->user()?->control_no ?? '016200';
        $historyTable = (new PDSUpdateHistory)->getTable();

        $touchedTables = PDSUpdateHistory::where('ControlNo', $userControlNo)
            ->distinct()
            ->pluck('TableName')
            ->filter()
            ->groupBy(fn($table) => strtolower((string) $table));

        $unionQuery = collect($this->updateModels)
            ->unique()
            ->map(fn(string $modelClass) => new $modelClass)
            ->filter(fn($model) => $touchedTables->has(strtolower($model->getTable())))
            ->map(function ($model) use ($historyTable, $userControlNo, $touchedTables) {
                $table = $model->getTable();
                $key = $model->getKeyName();
                $rawTableNames = $touchedTables->get(strtolower($table))->all();

                return DB::table("{$historyTable} as h")
                    ->join("{$table} as u", "u.{$key}", '=', 'h.TableID')
                    ->where('h.ControlNo', $userControlNo)
                    ->whereIn('h.TableName', $rawTableNames)
                    ->whereNotNull('u.ControlNo')
                    ->selectRaw('u.ControlNo as control_no, MAX(h.ActionDate) as latest_action_date, MAX(h.ID) as latest_id, COUNT(*) as total_updates')
                    ->groupBy('u.ControlNo');
            })
            ->reduce(fn($carry, $query) => $carry ? $carry->unionAll($query) : $query);

        if (! $unionQuery) {
            return response()->json([]);
        }

        $distinctEmployees = DB::query()
            ->fromSub($unionQuery, 'updated_employees')
            ->selectRaw('control_no, MAX(latest_action_date) as latest_action_date, MAX(latest_id) as latest_id, SUM(total_updates) as total_updates')
            ->groupBy('control_no');

        $employees = PersonalInfo::query()
            ->joinSub($distinctEmployees, 'ue', 'xPersonal.ControlNo', '=', 'ue.control_no')
            ->select([
                'xPersonal.ControlNo',
                'xPersonal.Surname',
                'xPersonal.Firstname',
                'xPersonal.MIddlename',
                'ue.latest_action_date',
                'ue.latest_id',
                'ue.total_updates',
            ])
            ->orderByDesc('ue.latest_id')
            ->cursorPaginate(Constants::RECORDS_PER_PAGE);

        return response()->json([
            ...$employees->toArray(),
            'data' => $employees->getCollection()->map(fn(PersonalInfo $employee) => [
                'control_no' => $employee->ControlNo,
                'employee_name' => $employee->name1,
                'latest_action_date' => $employee->latest_action_date,
                'total_updates' => (int) $employee->total_updates,
            ])->values(),
        ]);
    }

    public function getEmployeeUpdateHistory(string $controlNo)
    {
        $data = [];

        foreach ($this->updateModels as $key => $modelClass) {
            if ($key === 'personal-info-additional') {
                continue;
            }

            $data[$key] = $modelClass::whereNot('status', ApprovalStatus::Pending->value)
                ->where('ControlNo', $controlNo)
                ->orderByDesc('RequestDate')
                ->get()
                ->map(fn($item) => $this->formatUpdateItem($key, $item));
        }

        return response()->json($data);
    }


    private function formatUpdateItem(string $key, $item): array
    {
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

        $data = $this->normalizeUpdateAttributes($key, $item, $item->getFillable());
        $data['id'] = $item->getKey();
        $data['target'] = $targetKey;

        return $data;
    }


    private function extractHistoryUpdateData(string $section, $record): array
    {
        if ($section === 'personal-info') {
            return [
                'label' => $record->label,
                'dto' => $record->Dto,
            ];
        }

        $excluded = [
            'id',
            'controlno',
            'status',
            'remarks',
            'requestdate',
            'img',
            'type',
            'sessionid',
        ];

        $columns = array_values(array_filter(
            $record->getFillable(),
            fn(string $column) => ! in_array(strtolower($column), $excluded, true)
        ));

        return $this->normalizeUpdateAttributes($section, $record, $columns);
    }

    private function logPdsUpdateAction(string $section, $record, string $action, array $extraProperties = []): void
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


    private function normalizeUpdateAttributes(string $key, $item, array $columns): array
    {
        return collect($item->only($columns))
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
    }


    private function approvePersonalInfo(PersonalInfoUpdate $record): void
    {
        $isAdditional = in_array($record->col, (new PersonalInfoAdditional)->getFillable(), true);

        $target = $isAdditional
            ? PersonalInfoAdditional::where('ControlNo', $record->ControlNo)->firstOrFail()
            : PersonalInfo::where('ControlNo', $record->ControlNo)->firstOrFail();

        $target->update([$record->col => $record->Dto]);
    }

    private function approveProfilePicture(PicUpdate $record): void
    {
        $employee = PersonalInfo::where('ControlNo', $record->controlno ?? $record->ControlNo)->firstOrFail();
        $employee->update(['Pics' => $record->img]);
    }

    private function insertApprovedRecord(string $section, $record): void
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
