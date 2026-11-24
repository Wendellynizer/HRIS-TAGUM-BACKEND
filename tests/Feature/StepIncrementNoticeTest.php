<?php

use App\Models\ActiveEmployee;
use App\Models\HrisUser;
use App\Models\SalarySchedule;
use App\Models\Service;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = HrisUser::first() ?? HrisUser::factory()->create([
        'role' => 'superadmin',
    ]);
    Sanctum::actingAs($this->user, ['*']);
});

test('increase step creates new service and closes previous service with step increment', function () {
    $employee = ActiveEmployee::with('latestService')
        ->whereNotIn('Status', ['CASUAL', 'HONORARIUM', 'CONTRACTUAL', 'ELECTIVE'])
        ->whereHas('latestService')
        ->firstOrFail();

    $controlNo = $employee->ControlNo;
    $previousService = $employee->latestService;
    $grade = $previousService->Grades;
    $currentStep = (int) $previousService->Steps;
    $newStep = min($currentStep + 1, 8);

    $schedule = SalarySchedule::where(function ($query) use ($previousService) {
        $query->where('Status', $previousService->Status)
            ->orWhere('Status', 'REGULAR:ELECTIVE:CO-TERMINOUS:APPOINTED:TEMPORARY');
    })
        ->where('Grade', $grade)
        ->where('Steps', $newStep)
        ->orderByDesc('EffectivityDate')
        ->orderByDesc('Tranche')
        ->firstOrFail();

    $payload = [
        'new_step' => $newStep,
        'item_no' => 'ITEM-001',
        'previous_date' => '2027-01-31',
        'effectivity_date' => '2027-02-01',
    ];

    $response = $this->postJson("/api/nosi/increase-step/{$controlNo}", $payload);

    $response->assertOk()
        ->assertJson([
            'message' => 'Step increment processed successfully.',
            'service' => [
                'ControlNo' => $controlNo,
                'FromDate' => '2027-02-01',
                'Steps' => (string) $newStep,
                'Grades' => (string) $grade,
                'RateMon' => number_format((float) $schedule->Salary, 2, '.', ''),
            ],
        ]);

    $previousService->refresh();
    expect($previousService->SepDate?->format('Y-m-d'))->toBe('2027-01-31')
        ->and($previousService->SepCause)->toBe('STEP INCREMENT');
});

