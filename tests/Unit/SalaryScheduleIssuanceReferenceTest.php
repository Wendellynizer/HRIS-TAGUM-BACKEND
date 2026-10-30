<?php

use App\Http\Controllers\Libraries\SalaryScheduleController;
use App\Http\Requests\Libraries\SalarySchedules\StoreSalaryScheduleRequest;
use App\Http\Requests\Libraries\SalarySchedules\UpdateSalaryScheduleRequest;
use App\Models\SalarySchedule;
use App\Services\SalaryScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => ':memory:',
        'activitylog.enabled' => false,
    ]);
    DB::purge('sqlite');

    foreach (['2026_10_29_080548_create_tbl_salary_schedule_table.php', '2026_10_29_080549_add_issuance_reference_to_tbl_salary_schedule_table.php'] as $file) {
        (require database_path('migrations/'.$file))->up();
    }
});

test('stores and returns issuance reference for every salary step', function () {
    $reference = str_repeat('Issuance reference ', 30);
    $payload = [
        'employee_status' => 'REGULAR',
        'tranche' => 1,
        'effectivity_date' => '2026-01-01',
        'issuance_reference' => $reference,
        'salary_schedules' => [array_merge(['salary_grade' => '1'], array_fill_keys(array_map(fn (int $step): string => 'step'.$step, range(1, 8)), 1000))],
    ];
    $request = StoreSalaryScheduleRequest::create('/', 'POST', $payload);
    $request->setValidator(Validator::make($payload, $request->rules()));
    $service = new SalaryScheduleService;
    $controller = new SalaryScheduleController;

    expect($controller->store($request, $service)->getStatusCode())->toBe(201);
    expect(SalarySchedule::count())->toBe(8);
    expect(SalarySchedule::pluck('IssuanceReference')->unique()->all())->toBe([$reference]);
    expect((new SalarySchedule(['IssuanceReference' => $reference]))->IssuanceReference)->toBe($reference);
    expect($controller->show(new Request, $service, 'REGULAR', '1')->getData(true)['issuance_reference'])->toBe($reference);

    $steps = array_fill_keys(array_map(fn (int $step): string => 'step'.$step, range(1, 8)), 1000);
    foreach ([['issuance_reference' => 'Revised reference'], [], ['issuance_reference' => null]] as $change) {
        $update = UpdateSalaryScheduleRequest::create('/', 'POST', array_merge($steps, $change));
        $update->setValidator(Validator::make($update->all(), $update->rules()));
        $controller->update($update, $service, 'REGULAR', '1', 1, '2026-01-01');
        $expected = array_key_exists('issuance_reference', $change) ? $change['issuance_reference'] : 'Revised reference';
        expect(SalarySchedule::pluck('IssuanceReference')->unique()->all())->toBe([$expected]);
    }
});

test('issuance reference accepts omission and null but rejects non-string input', function (string $requestClass) {
    $rules = ['issuance_reference' => (new $requestClass)->rules()['issuance_reference']];

    expect(Validator::make([], $rules)->passes())->toBeTrue();
    expect(Validator::make(['issuance_reference' => null], $rules)->passes())->toBeTrue();
    expect(Validator::make(['issuance_reference' => ['invalid']], $rules)->fails())->toBeTrue();
})->with([[StoreSalaryScheduleRequest::class], [UpdateSalaryScheduleRequest::class]]);
