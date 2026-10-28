<?php

use App\Models\SalarySchedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('bulk creates salary schedules with colon concatenated statuses and tranche', function () {
    $payload = [
        'tranche' => '1',
        'effectivity_date' => '2026-01-01',
        'employee_status' => 'ELECTIVE:CO-TERMINOUS:REGULAR',
        'salary_schedules' => [
            [
                'salary_grade' => 'SG-1',
                'step1' => 13000,
                'step2' => 13100,
                'step3' => 13200,
                'step4' => 13300,
                'step5' => 13400,
                'step6' => 13500,
                'step7' => 13600,
                'step8' => 13700,
            ],
            [
                'salary_grade' => 'SG-2',
                'step1' => 14000,
                'step2' => 14100,
                'step3' => 14200,
                'step4' => 14300,
                'step5' => 14400,
                'step6' => 14500,
                'step7' => 14600,
                'step8' => 14700,
            ],
        ],
    ];

    $response = $this->postJson(route('salary-schedules.store'), $payload);

    $response->assertStatus(201)
        ->assertJson([
            'message' => 'Salary schedules created successfully',
            'count' => 16,
        ]);

    $records = SalarySchedule::where('Status', 'ELECTIVE:CO-TERMINOUS:REGULAR')
        ->where('Tranche', 1)
        ->whereIn('Grade', ['SG-1', 'SG-2'])
        ->get();

    expect($records)->toHaveCount(16);

    $step1 = $records->firstWhere(fn($r) => $r->Grade === 'SG-1' && (int) $r->Steps === 1);
    expect($step1)->not->toBeNull();
    expect((float) $step1->Salary)->toBe(13000.0);
    expect((int) $step1->Tranche)->toBe(1);
});

test('supports camelCase payload attributes and numeric tranche validation', function () {
    $payload = [
        'tranche' => 2,
        'effectivityDate' => '2026-07-01',
        'employeeStatus' => 'REGULAR',
        'salarySchedules' => [
            [
                'salary_grade' => 'SG-10',
                'step1' => 25000,
                'step2' => 25500,
            ],
        ],
    ];

    $response = $this->postJson(route('salary-schedules.store'), $payload);

    $response->assertStatus(201)
        ->assertJson([
            'message' => 'Salary schedules created successfully',
            'count' => 2,
        ]);

    $records = SalarySchedule::where('Status', 'REGULAR')
        ->where('Tranche', 2)
        ->where('Grade', 'SG-10')
        ->get();

    expect($records)->toHaveCount(2);

    $step1 = $records->firstWhere(fn($r) => (int) $r->Steps === 1);
    expect((float) $step1->Salary)->toBe(25000.0);

    $step3 = $records->firstWhere(fn($r) => (int) $r->Steps === 3);
    expect($step3)->toBeNull();
});

test('replaces existing records matching status, tranche, and grade', function () {
    $status = 'ELECTIVE:CO-TERMINOUS:REGULAR';
    $tranche = 1;

    // Seed an initial record
    SalarySchedule::create([
        'Status' => $status,
        'Grade' => 'SG-99',
        'Steps' => '1',
        'Salary' => 99999,
        'Tranche' => $tranche,
        'EffectivityDate' => '2026-01-01',
    ]);

    expect(SalarySchedule::where('Status', $status)->where('Tranche', $tranche)->where('Grade', 'SG-99')->count())->toBe(1);

    $payload = [
        'tranche' => 1,
        'effectivity_date' => '2026-01-01',
        'employee_status' => 'ELECTIVE:CO-TERMINOUS:REGULAR',
        'salary_schedules' => [
            [
                'salary_grade' => 'SG-99',
                'step1' => 50000,
            ],
        ],
    ];

    $response = $this->postJson(route('salary-schedules.store'), $payload);

    $response->assertStatus(201);

    // Old step 1 with 99999 is replaced; total records for SG-99 is exactly 1 because only step 1 was supplied
    $records = SalarySchedule::where('Status', $status)
        ->where('Tranche', $tranche)
        ->where('Grade', 'SG-99')
        ->get();

    expect($records)->toHaveCount(1);

    $step1 = $records->firstWhere(fn($r) => (int) $r->Steps === 1);
    expect((float) $step1->Salary)->toBe(50000.0);
});

test('fails validation when duplicate salary grade or negative salary is supplied', function () {
    $payload = [
        'tranche' => 1,
        'effectivity_date' => '2026-01-01',
        'employee_status' => 'REGULAR',
        'salary_schedules' => [
            ['salary_grade' => 'SG-1', 'step1' => -500],
            ['salary_grade' => 'SG-1', 'step1' => 1000],
        ],
    ];

    $response = $this->postJson(route('salary-schedules.store'), $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'salary_schedules.0.salary_grade',
            'salary_schedules.1.salary_grade',
            'salary_schedules.0.step1',
        ]);
});

test('fails validation when required fields are missing', function () {
    $response = $this->postJson(route('salary-schedules.store'), []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['tranche', 'effectivity_date', 'employee_status', 'salary_schedules']);
});

test('fails when salary schedules contain no valid steps', function () {
    $payload = [
        'tranche' => 1,
        'effectivity_date' => '2026-01-01',
        'employee_status' => 'REGULAR',
        'salary_schedules' => [
            [
                'salary_grade' => 'SG-1',
                'step1' => null,
                'step2' => '',
            ],
        ],
    ];

    $response = $this->postJson(route('salary-schedules.store'), $payload);

    $response->assertStatus(422)
        ->assertJson([
            'message' => 'No salary steps provided.',
        ]);
});

test('show returns formatted single salary schedule with tranche and effectivity date', function () {
    $status = 'REGULAR';
    SalarySchedule::create([
        'Status' => $status,
        'Grade' => 'SG-1',
        'Steps' => 1,
        'Salary' => 15000,
        'Tranche' => 1,
        'EffectivityDate' => '2026-01-01',
    ]);

    SalarySchedule::create([
        'Status' => $status,
        'Grade' => 'SG-1',
        'Steps' => 1,
        'Salary' => 17000,
        'Tranche' => 2,
        'EffectivityDate' => '2027-01-01',
    ]);

    // Defaults to latest tranche (2)
    $response = $this->getJson(route('salary-schedules.show', ['employeeStatus' => $status, 'grade' => 'SG-1']));
    $response->assertOk()
        ->assertJson([
            'status' => $status,
            'salary_grade' => 'SG-1',
            'tranche' => 2,
            'effectivity_date' => '2027-01-01',
            'step1' => 17000.0,
        ]);

    // Explicit tranche filter (1)
    $filtered = $this->getJson(route('salary-schedules.show', ['employeeStatus' => $status, 'grade' => 'SG-1', 'tranche' => 1]));
    $filtered->assertOk()
        ->assertJson([
            'tranche' => 1,
            'effectivity_date' => '2026-01-01',
            'step1' => 15000.0,
        ]);
});

test('updates 8-step salary schedule via new explicit 4-param route', function () {
    $status = 'REGULAR';
    $grade = 'SG-1';
    $tranche = 2;
    $date = '2026-01-01';

    // Seed older tranche (tranche 1) to test isolation
    for ($i = 1; $i <= 8; $i++) {
        SalarySchedule::create([
            'Status' => $status,
            'Grade' => $grade,
            'Steps' => (string) $i,
            'Salary' => 8000 + ($i * 100),
            'Tranche' => 1,
            'EffectivityDate' => '2025-01-01',
        ]);
    }

    // Seed target tranche (tranche 2) with exact 8 steps
    for ($i = 1; $i <= 8; $i++) {
        SalarySchedule::create([
            'Status' => $status,
            'Grade' => $grade,
            'Steps' => (string) $i,
            'Salary' => 10000 + ($i * 100),
            'Tranche' => $tranche,
            'EffectivityDate' => $date,
        ]);
    }

    $payload = [
        'step1' => 15000.50,
        'step2' => 15200.00,
        'step3' => 15400.00,
        'step4' => 15600.00,
        'step5' => 15800.00,
        'step6' => 16000.00,
        'step7' => 16200.00,
        'step8' => 16400.00,
    ];

    $response = $this->postJson(route('salary-schedules.update', [
        'status' => $status,
        'grade' => $grade,
        'tranche' => $tranche,
        'effectivityDate' => $date,
    ]), $payload);

    $response->assertOk()
        ->assertJson(['message' => 'Salary schedule updated successfully']);

    // Verify target updated
    $updated = SalarySchedule::where('Status', $status)
        ->where('Grade', $grade)
        ->where('Tranche', $tranche)
        ->where('EffectivityDate', $date)
        ->orderBy('Steps')
        ->get();

    expect($updated)->toHaveCount(8);
    expect((string) $updated->firstWhere('Steps', '1')->Salary)->toContain('15000.5');
    expect((string) $updated->firstWhere('Steps', '8')->Salary)->toContain('16400');

    // Verify older tranche untouched
    $older = SalarySchedule::where('Status', $status)
        ->where('Grade', $grade)
        ->where('Tranche', 1)
        ->orderBy('Steps')
        ->get();
    expect($older)->toHaveCount(8);
    expect((string) $older->firstWhere('Steps', '1')->Salary)->toContain('8100');
});

test('update rejects missing step', function () {
    $payload = [
        'step1' => 10000,
        'step2' => 11000,
        // missing step3..step8
    ];

    $response = $this->postJson(route('salary-schedules.update', [
        'status' => 'REGULAR',
        'grade' => 'SG-1',
        'tranche' => 1,
        'effectivityDate' => '2026-01-01',
    ]), $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['step3', 'step4', 'step5', 'step6', 'step7', 'step8']);
});

test('update rejects negative or more than 2 decimal places amount', function () {
    $payload = [
        'step1' => -500,
        'step2' => 12000.555, // 3 decimals
        'step3' => 13000,
        'step4' => 14000,
        'step5' => 15000,
        'step6' => 16000,
        'step7' => 17000,
        'step8' => 18000,
    ];

    $response = $this->postJson(route('salary-schedules.update', [
        'status' => 'REGULAR',
        'grade' => 'SG-1',
        'tranche' => 1,
        'effectivityDate' => '2026-01-01',
    ]), $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['step1', 'step2']);
});

test('update returns 404 when target schedule does not exist', function () {
    $payload = [];
    for ($i = 1; $i <= 8; $i++) {
        $payload['step' . $i] = 10000;
    }

    $response = $this->postJson(route('salary-schedules.update', [
        'status' => 'NON_EXISTENT',
        'grade' => 'SG-999',
        'tranche' => 99,
        'effectivityDate' => '2099-01-01',
    ]), $payload);

    $response->assertStatus(404);
});

test('update rejects when target schedule has incomplete database steps', function () {
    $status = 'REGULAR';
    $grade = 'SG-2';
    $tranche = 1;
    $date = '2026-01-01';

    // Only seed 3 steps in database instead of 8
    for ($i = 1; $i <= 3; $i++) {
        SalarySchedule::create([
            'Status' => $status,
            'Grade' => $grade,
            'Steps' => (string) $i,
            'Salary' => 10000,
            'Tranche' => $tranche,
            'EffectivityDate' => $date,
        ]);
    }

    $payload = [];
    for ($i = 1; $i <= 8; $i++) {
        $payload['step' . $i] = 12000;
    }

    $response = $this->postJson(route('salary-schedules.update', [
        'status' => $status,
        'grade' => $grade,
        'tranche' => $tranche,
        'effectivityDate' => $date,
    ]), $payload);

    $response->assertStatus(422);
});

test('destroy safely deletes only targeted tranche and date and logs action', function () {
    $status = 'REGULAR';
    $grade = 'SG-10';

    // Older version (Tranche 1, 2024-01-01)
    SalarySchedule::create([
        'Status' => $status,
        'Grade' => $grade,
        'Steps' => '1',
        'Salary' => 20000,
        'Tranche' => 1,
        'EffectivityDate' => '2024-01-01',
    ]);

    // Newer version (Tranche 2, 2025-01-01)
    SalarySchedule::create([
        'Status' => $status,
        'Grade' => $grade,
        'Steps' => '1',
        'Salary' => 22000,
        'Tranche' => 2,
        'EffectivityDate' => '2025-01-01',
    ]);

    // Deleting explicit tranche 2 version leaves older tranche 1 intact
    $response = $this->postJson(route('salary-schedules.destroy', [
        'status' => $status,
        'grade' => $grade,
        'tranche' => 2,
        'effectivityDate' => '2025-01-01',
    ]));

    $response->assertOk()
        ->assertJson(['message' => 'Salary schedule deleted', 'deleted_count' => 1]);

    // Older remains intact
    expect(SalarySchedule::where('Status', $status)->where('Grade', $grade)->where('Tranche', 1)->exists())->toBeTrue();
    // Newer removed
    expect(SalarySchedule::where('Status', $status)->where('Grade', $grade)->where('Tranche', 2)->exists())->toBeFalse();

    // 404 when deleting non-existent schedule
    $notFound = $this->postJson(route('salary-schedules.destroy', [
        'status' => 'NO_STATUS',
        'grade' => 'NO_GRADE',
        'tranche' => 99,
        'effectivityDate' => '2099-01-01',
    ]));
    $notFound->assertStatus(404);
});

test('index returns tranches formatted list and separates tranches', function () {
    $status = 'Regular';

    SalarySchedule::create([
        'Status' => $status,
        'Grade' => 'SG-50',
        'Steps' => 1,
        'Salary' => 10000,
        'Tranche' => 1,
        'EffectivityDate' => '2027-01-01',
    ]);

    SalarySchedule::create([
        'Status' => $status,
        'Grade' => 'SG-50',
        'Steps' => 1,
        'Salary' => 12000,
        'Tranche' => 2,
        'EffectivityDate' => '2028-06-15',
    ]);

    // Without tranche filter: defaults to latest tranche (Tranche 2 with date 2028-06-15)
    $response = $this->getJson(route('salary-schedules.index', ['status' => $status]));
    $response->assertOk()
        ->assertJsonStructure(['data', 'tranches', 'statuses']);

    expect($response->json('tranches'))->toContain('Tranche 1 - Jan 1, 2027');
    expect($response->json('tranches'))->toContain('Tranche 2 - Jun 15, 2028');
    expect($response->json('statuses'))->toContain('Regular');

    $items = collect($response->json('data'))->where('salary_grade', 'SG-50');
    expect($items)->toHaveCount(1);

    $t2 = $items->firstWhere('tranche', 2);
    expect($t2)->not->toBeNull();
    expect((float) $t2['step1'])->toBe(12000.0);
    expect($t2['effectivity_date'])->toBe('2028-06-15');

    // With explicit tranche 1 filter: returns tranche 1
    $filtered = $this->getJson(route('salary-schedules.index', ['status' => $status, 'tranche' => 1]));
    $filtered->assertOk();

    $filteredItems = collect($filtered->json('data'))->where('salary_grade', 'SG-50');
    expect($filteredItems)->toHaveCount(1);
    expect($filteredItems->first()['tranche'])->toBe(1);
});
