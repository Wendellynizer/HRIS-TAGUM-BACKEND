<?php

namespace App\Services;

use App\Models\SalarySchedule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class SalaryScheduleService
{
    /**
     * Get single formatted salary schedule.
     *
     * @return array<string, mixed>
     */
    public function getSchedule(
        string $employeeStatus,
        string $grade,
        ?int $tranche = null,
        ?string $effectivityDate = null,
        ?string $issuanceReference = null,
        bool $isLegacy = false
    ): array {
        $query = SalarySchedule::where('Status', $employeeStatus)
            ->where('Grade', $grade);

        if ($isLegacy) {
            $query->whereNull('IssuanceReference')->whereNull('Tranche');
        } else {
            if (! blank($issuanceReference)) {
                $query->where('IssuanceReference', $issuanceReference);
            }

            if (! blank($tranche)) {
                $query->whereRaw('COALESCE(Tranche, 3) = ?', [(int) $tranche]);
            }
        }

        if (! blank($effectivityDate)) {
            $query->where('EffectivityDate', $effectivityDate);
        }

        // Default to latest matching tranche & effectivity if not fully specified
        if (! $isLegacy && (blank($tranche) || blank($effectivityDate) || blank($issuanceReference))) {
            $latest = (clone $query)->orderByDesc('EffectivityDate')->orderByDesc(DB::raw('COALESCE(Tranche, 3)'))->first();
            if ($latest) {
                if (blank($issuanceReference) && ! blank($latest->IssuanceReference)) {
                    $query->where('IssuanceReference', $latest->IssuanceReference);
                }
                if (blank($tranche)) {
                    $query->whereRaw('COALESCE(Tranche, 3) = ?', [(int) ($latest->Tranche ?? 3)]);
                }
                if (blank($effectivityDate)) {
                    $query->where('EffectivityDate', $latest->EffectivityDate);
                }
            }
        }

        $steps = $query->get();

        if ($steps->isEmpty()) {
            throw new NotFoundHttpException('Salary schedule not found');
        }

        $first = $steps->first();
        $formattedEffectivityDate = $first->EffectivityDate instanceof \DateTimeInterface
            ? $first->EffectivityDate->format('Y-m-d')
            : ($first->EffectivityDate ? substr((string) $first->EffectivityDate, 0, 10) : null);

        $ref = $first->IssuanceReference;
        $trancheVal = $first->Tranche;
        $issuanceValue = (blank($ref) && blank($trancheVal))
            ? 'legacy'
            : md5($ref . '|' . $trancheVal);

        $formatted = [
            'issuance' => $issuanceValue,
            'status' => $employeeStatus,
            'salary_grade' => $grade,
            'tranche' => (int) ($first->Tranche ?? 3),
            'effectivity_date' => $formattedEffectivityDate,
            'issuance_reference' => $first->IssuanceReference,
        ];

        for ($i = 1; $i <= 8; $i++) {
            $formatted['step' . $i] = 0.00;
        }

        foreach ($steps as $step) {
            if (isset($step->Steps) && $step->Steps >= 1 && $step->Steps <= 8) {
                $formatted['step' . $step->Steps] = (float) $step->Salary;
            }
        }

        return $formatted;
    }

    /**
     * Store bulk salary schedules.
     *
     * @param  array<string, mixed>  $validated
     * @return int Count of created step rows
     */
    public function createSchedules(array $validated): int
    {
        $status = strtoupper(trim($validated['employee_status']));
        $issuanceReference = $validated['issuance_reference'] ?? null;
        $tranche = (int) $validated['tranche'];
        $effectivityDate = $validated['effectivity_date'];
        $schedules = $validated['salary_schedules'];

        $insertRows = [];
        foreach ($schedules as $item) {
            $grade = $item['salary_grade'];

            for ($i = 1; $i <= 8; $i++) {
                $val = $item['step' . $i] ?? null;
                if (blank($val)) {
                    continue;
                }

                $insertRows[] = [
                    'Status' => $status,
                    'Grade' => $grade,
                    'Steps' => (string) $i,
                    'Salary' => (float) $val,
                    'Tranche' => $tranche,
                    'EffectivityDate' => $effectivityDate,
                    'IssuanceReference' => $issuanceReference,
                ];
            }
        }

        if (empty($insertRows)) {
            throw new UnprocessableEntityHttpException('No salary steps provided.');
        }

        $grades = array_column($schedules, 'salary_grade');

        return DB::transaction(function () use ($status, $tranche, $effectivityDate, $issuanceReference, $grades, $insertRows) {
            $deleteQuery = SalarySchedule::where('Status', $status)
                ->where('Tranche', $tranche)
                ->where('EffectivityDate', $effectivityDate)
                ->whereIn('Grade', $grades);

            if (! blank($issuanceReference)) {
                $deleteQuery->where('IssuanceReference', $issuanceReference);
            }

            $deleteQuery->delete();

            foreach (array_chunk($insertRows, 100) as $chunk) {
                SalarySchedule::insert($chunk);
            }

            $actor = auth()->user()?->getFullName() ?? 'System';
            $gradeList = implode(', ', $grades);
            ActivityLoggerService::logAction(
                'Salary Schedule Library',
                "{$actor} created salary schedules for Status [{$status}], Tranche [{$tranche}], Issuance [{$issuanceReference}], Grades [{$gradeList}].",
                null,
                [
                    'status' => $status,
                    'tranche' => $tranche,
                    'effectivity_date' => $effectivityDate,
                    'issuance_reference' => $issuanceReference,
                    'grades' => $grades,
                    'total_records' => count($insertRows),
                ],
                'bulk_created'
            );

            return count($insertRows);
        });
    }

    /**
     * Bulk-update salary schedules for a given issuance + effectivity date.
     *
     * Each entry in $schedules must carry employee_status, salary_grade, and step1–step8.
     *
     * @param  array{is_legacy?: bool, issuance_reference?: string|null, tranche?: int|null}  $issuance
     * @param  array<int, array<string, mixed>>  $schedules
     * @return int  Number of step-rows actually updated
     */
    public function bulkUpdateSchedules(
        array $issuance,
        string $effectivityDate,
        array $schedules
    ): int {
        return DB::transaction(function () use ($issuance, $effectivityDate, $schedules) {
            $isLegacy = $issuance['is_legacy'] ?? false;
            $issuanceReference = $issuance['issuance_reference'] ?? null;
            $tranche = $issuance['tranche'] ?? null;

            $totalUpdated = 0;
            $logEntries = [];

            foreach ($schedules as $item) {
                $status = strtoupper(trim($item['employee_status']));
                $grade = $item['salary_grade'];

                $query = SalarySchedule::query()
                    ->where('Status', $status)
                    ->where('Grade', $grade)
                    ->where('EffectivityDate', $effectivityDate);

                if ($isLegacy) {
                    $query->whereNull('IssuanceReference')->whereNull('Tranche');
                } else {
                    if (! blank($issuanceReference)) {
                        $query->where('IssuanceReference', $issuanceReference);
                    }
                    if (! blank($tranche)) {
                        $query->where('Tranche', $tranche);
                    }
                }

                $existingRows = $query->lockForUpdate()->get();
                $byStep = $existingRows->keyBy(fn ($r) => (int) $r->Steps);

                $before = [];
                $after = [];

                for ($i = 1; $i <= 8; $i++) {
                    $newSalary = (string) $item['step' . $i];
                    $record = $byStep->get($i);

                    if ($record) {
                        $oldSalary = (string) $record->Salary;
                        $before['step' . $i] = $oldSalary;
                        $after['step' . $i] = $newSalary;

                        if ($oldSalary !== $newSalary) {
                            $record->Salary = $newSalary;
                            $record->save();
                            $totalUpdated++;
                        }
                    } else {
                        // Step row missing — insert it
                        SalarySchedule::create([
                            'Status' => $status,
                            'Grade' => $grade,
                            'Steps' => (string) $i,
                            'Salary' => $newSalary,
                            'Tranche' => $isLegacy ? null : $tranche,
                            'EffectivityDate' => $isLegacy ? null : $effectivityDate,
                            'IssuanceReference' => $isLegacy ? null : $issuanceReference,
                        ]);
                        $after['step' . $i] = $newSalary;
                        $totalUpdated++;
                    }
                }

                $logEntries[] = [
                    'status' => $status,
                    'grade' => $grade,
                    'before' => $before,
                    'after' => $after,
                ];
            }

            $actor = auth()->user()?->getFullName() ?? 'System';
            $grades = array_column($schedules, 'salary_grade');
            ActivityLoggerService::logAction(
                'Salary Schedule Library',
                "{$actor} bulk-updated salary schedules for Tranche [{$tranche}], Date [{$effectivityDate}], Grades [" . implode(', ', $grades) . '].',
                null,
                [
                    'tranche' => $tranche,
                    'effectivity_date' => $effectivityDate,
                    'issuance_reference' => $issuanceReference,
                    'is_legacy' => $isLegacy,
                    'entries' => $logEntries,
                    'total_updated' => $totalUpdated,
                ],
                'bulk_updated'
            );

            return $totalUpdated;
        });
    }

    /**
     * Delete salary schedule step(s) or an entire grade for a given issuance and status.
     *
     * @param  array{is_legacy?: bool, issuance_reference?: string|null, tranche?: int|null}  $issuance
     */
    public function deleteSchedule(
        array $issuance,
        string $status,
        string $grade,
        ?string $step = null
    ): int {
        $isLegacy = $issuance['is_legacy'] ?? false;
        $issuanceReference = $issuance['issuance_reference'] ?? null;
        $tranche = $issuance['tranche'] ?? null;

        $query = SalarySchedule::where('Status', strtoupper(trim($status)))
            ->where('Grade', $grade);

        if ($isLegacy) {
            $query->whereNull('IssuanceReference')->whereNull('Tranche');
        } else {
            if (! blank($issuanceReference)) {
                $query->where('IssuanceReference', $issuanceReference);
            }
            if (! blank($tranche)) {
                $query->where('Tranche', $tranche);
            }
        }

        if (! blank($step)) {
            $query->where('Steps', $step);
        }

        $records = $query->get();
        if ($records->isEmpty()) {
            throw new NotFoundHttpException('Salary schedule not found');
        }

        return DB::transaction(function () use ($query, $status, $grade, $tranche, $issuanceReference, $step, $isLegacy) {
            $count = $query->delete();

            $actor = auth()->user()?->getFullName() ?? 'System';
            $stepDesc = $step ? "Step [{$step}]" : "all steps";

            ActivityLoggerService::logAction(
                'Salary Schedule Library',
                "{$actor} deleted salary schedule ({$stepDesc}) for Status [{$status}], Grade [{$grade}], Tranche [{$tranche}].",
                null,
                [
                    'status' => $status,
                    'grade' => $grade,
                    'step' => $step,
                    'tranche' => $tranche,
                    'issuance_reference' => $issuanceReference,
                    'is_legacy' => $isLegacy,
                    'deleted_records' => $count,
                ],
                'deleted'
            );

            return $count;
        });
    }
}
