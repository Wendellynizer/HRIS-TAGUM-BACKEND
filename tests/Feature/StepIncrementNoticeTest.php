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

test('index accepts m-Y filter_date and rejects Y-m-d format', function () {
    $this->getJson('/api/nosi?filter_date=12-2026')->assertOk();

    $this->getJson('/api/nosi?filter_date=2026-12-04')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['filter_date']);
});

test('increase step allows increment when employee reaches 3 years within the effectivity month', function () {
    $employee = ActiveEmployee::with('latestService')
        ->whereIn('Status', \App\Services\StepIncrementNoticeService::ELIGIBLE_STATUS)
        ->where('Steps', '<', 8)
        ->whereHas('latestService')
        ->firstOrFail();

    $controlNo = $employee->ControlNo;
    $previousService = $employee->latestService;
    $newStep = (int) $previousService->Steps + 1;

    Service::where('ControlNo', $controlNo)
        ->where('PMID', '!=', $previousService->PMID)
        ->delete();

    $previousService->update([
        'FromDate' => '2023-12-20',
        'ToDate' => '2027-12-01',
        'SepCause' => '',
    ]);

    $response = $this->postJson("/api/nosi/increase-step/{$controlNo}", [
        'new_step' => $newStep,
        'previous_date' => '2026-12-03',
        'effectivity_date' => '2026-12-04',
    ]);

    $response->assertOk()
        ->assertJson([
            'message' => 'Step increment processed successfully.',
        ]);
});

test('increase step rejects increment when employee does not reach 3 years within the effectivity month', function () {
    $employee = ActiveEmployee::with('latestService')
        ->whereIn('Status', \App\Services\StepIncrementNoticeService::ELIGIBLE_STATUS)
        ->where('Steps', '<', 8)
        ->whereHas('latestService')
        ->firstOrFail();

    $controlNo = $employee->ControlNo;
    $previousService = $employee->latestService;
    $newStep = (int) $previousService->Steps + 1;

    Service::where('ControlNo', $controlNo)
        ->where('PMID', '!=', $previousService->PMID)
        ->delete();

    $previousService->update([
        'FromDate' => '2024-01-15',
        'ToDate' => '2027-12-01',
        'SepCause' => '',
    ]);

    $response = $this->postJson("/api/nosi/increase-step/{$controlNo}", [
        'new_step' => $newStep,
        'previous_date' => '2026-12-03',
        'effectivity_date' => '2026-12-04',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'message' => 'This employee is not eligible for a step increment.',
        ]);
});

test('increase step rejects increment when employee is already at step 8', function () {
    $employee = ActiveEmployee::with('latestService')
        ->whereIn('Status', \App\Services\StepIncrementNoticeService::ELIGIBLE_STATUS)
        ->whereHas('latestService')
        ->firstOrFail();

    $controlNo = $employee->ControlNo;
    $previousService = $employee->latestService;

    $previousService->update([
        'Steps' => '8',
    ]);

    $response = $this->postJson("/api/nosi/increase-step/{$controlNo}", [
        'new_step' => 8,
        'previous_date' => '2026-12-03',
        'effectivity_date' => '2026-12-04',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'message' => 'This employee is already at step 8.',
        ]);
});


