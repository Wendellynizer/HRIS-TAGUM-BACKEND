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
     * @param string $employeeStatus
     * @param string $grade
     * @param int|null $tranche
     * @param string|null $effectivityDate
     * @return array<string, mixed>
     */
    public function getSchedule(string $employeeStatus, string $grade, ?int $tranche = null, ?string $effectivityDate = null): array
    {
        $query = SalarySchedule::where('Status', $employeeStatus)
            ->where('Grade', $grade);

        if (! blank($tranche)) {
            $query->where('Tranche', $tranche);
        }

        if (! blank($effectivityDate)) {
            $query->where('EffectivityDate', $effectivityDate);
        }

        // Default to latest matching tranche & effectivity if not fully specified
        if (blank($tranche) || blank($effectivityDate)) {
            $latest = (clone $query)->orderByDesc('EffectivityDate')->orderByDesc('Tranche')->first();
            if ($latest) {
                if (blank($tranche)) {
                    $query->where('Tranche', $latest->Tranche);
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

        $formatted = [
            'status' => $employeeStatus,
            'salary_grade' => $grade,
            'tranche' => $first->Tranche !== null ? (int) $first->Tranche : null,
            'effectivity_date' => $formattedEffectivityDate,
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
     * @param array<string, mixed> $validated
     * @return int Count of created step rows
     */
    public function createSchedules(array $validated): int
    {
        $status = strtoupper(trim($validated['employee_status']));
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
                ];
            }
        }

        if (empty($insertRows)) {
            throw new UnprocessableEntityHttpException('No salary steps provided.');
        }

        $grades = array_column($schedules, 'salary_grade');

        return DB::transaction(function () use ($status, $tranche, $effectivityDate, $grades, $insertRows) {
            SalarySchedule::where('Status', $status)
                ->where('Tranche', $tranche)
                ->where('EffectivityDate', $effectivityDate)
                ->whereIn('Grade', $grades)
                ->delete();

            foreach (array_chunk($insertRows, 100) as $chunk) {
                SalarySchedule::insert($chunk);
            }

            $actor = auth()->user()?->getFullName() ?? 'System';
            $gradeList = implode(', ', $grades);
            ActivityLoggerService::logAction(
                'Salary Schedule Library',
                "{$actor} created salary schedules for Status [{$status}], Tranche [{$tranche}], Grades [{$gradeList}].",
                null,
                [
                    'status' => $status,
                    'tranche' => $tranche,
                    'effectivity_date' => $effectivityDate,
                    'grades' => $grades,
                    'total_records' => count($insertRows),
                ],
                'bulk_created'
            );

            return count($insertRows);
        });
    }

    /**
     * Update an exact 8-step salary schedule.
     *
     * @param string $status
     * @param string $grade
     * @param int $tranche
     * @param string $effectivityDate
     * @param array<string, mixed> $validatedData
     * @return Collection<int, SalarySchedule>
     */
    public function updateSchedule(
        string $status,
        string $grade,
        int $tranche,
        string $effectivityDate,
        array $validatedData
    ): Collection {
        return DB::transaction(function () use ($status, $grade, $tranche, $effectivityDate, $validatedData) {
            // Row-level lock on the exact 8 steps
            $existingRows = SalarySchedule::query()
                ->where('Status', $status)
                ->where('Grade', $grade)
                ->where('Tranche', $tranche)
                ->where('EffectivityDate', $effectivityDate)
                ->lockForUpdate()
                ->get();

            if ($existingRows->isEmpty()) {
                throw new NotFoundHttpException('Salary schedule not found.');
            }

            if ($existingRows->count() !== 8) {
                throw new UnprocessableEntityHttpException(
                    "Target schedule must have exactly 8 steps to replace. Found {$existingRows->count()}."
                );
            }

            // Verify steps 1..8 are all present in DB
            $byStep = $existingRows->keyBy(fn($r) => (int) $r->Steps);
            for ($i = 1; $i <= 8; $i++) {
                if (! $byStep->has($i)) {
                    throw new UnprocessableEntityHttpException("Target schedule missing step {$i}.");
                }
            }

            $beforeValues = [];
            $afterValues = [];

            // Update salary step values without converting to float
            for ($i = 1; $i <= 8; $i++) {
                $record = $byStep->get($i);
                $oldSalary = (string) $record->Salary;
                $newSalary = (string) $validatedData['step' . $i];

                $beforeValues['step' . $i] = $oldSalary;
                $afterValues['step' . $i] = $newSalary;

                if ($oldSalary !== $newSalary) {
                    $record->Salary = $newSalary;
                    $record->save();
                }
            }

            // Log activity only on commit
            $actor = auth()->user()?->getFullName() ?? 'System';
            ActivityLoggerService::logAction(
                'Salary Schedule Library',
                "{$actor} updated salary schedule for Status [{$status}], Grade [{$grade}], Tranche [{$tranche}], Date [{$effectivityDate}].",
                null,
                [
                    'status' => $status,
                    'grade' => $grade,
                    'tranche' => $tranche,
                    'effectivity_date' => $effectivityDate,
                    'before' => $beforeValues,
                    'after' => $afterValues,
                ],
                'updated'
            );

            return $existingRows->fresh();
        });
    }

    /**
     * Delete an exact salary schedule version safely.
     *
     * @param string $status
     * @param string $grade
     * @param int $tranche
     * @param string $effectivityDate
     * @return int Deleted row count
     */
    public function deleteSchedule(string $status, string $grade, int $tranche, string $effectivityDate): int
    {
        $query = SalarySchedule::where('Status', $status)
            ->where('Grade', $grade)
            ->where('Tranche', $tranche)
            ->where('EffectivityDate', $effectivityDate);

        $records = $query->get();
        if ($records->isEmpty()) {
            throw new NotFoundHttpException('Salary schedule not found');
        }

        return DB::transaction(function () use ($query, $status, $grade, $tranche, $effectivityDate) {
            $count = $query->delete();

            $actor = auth()->user()?->getFullName() ?? 'System';
            ActivityLoggerService::logAction(
                'Salary Schedule Library',
                "{$actor} deleted salary schedule for Status [{$status}], Grade [{$grade}], Tranche [{$tranche}], Date [{$effectivityDate}].",
                null,
                [
                    'status' => $status,
                    'grade' => $grade,
                    'tranche' => $tranche,
                    'effectivity_date' => $effectivityDate,
                    'deleted_records' => $count,
                ],
                'deleted'
            );

            return $count;
        });
    }
}
