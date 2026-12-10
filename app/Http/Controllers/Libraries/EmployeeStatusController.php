<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\EmployeeStatuses\StoreEmployeeStatusRequest;
use App\Http\Requests\Libraries\EmployeeStatuses\UpdateEmployeeStatusRequest;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\Lookups\EmployeeStatusResource;
use App\Models\EmployeeStatus;
use Illuminate\Http\JsonResponse;

class EmployeeStatusController extends Controller
{

    const EXCLUDED_STATUS = [
        'JOB ORDER',
    ];

    /**
     * employee-statuses.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $statuses = EmployeeStatus::query()
            ->whereNotIn('Descriptions', self::EXCLUDED_STATUS)
            ->applySearch([
                'Codes',
                'Descriptions',
            ])
            ->applySort(
                allowedColumns: [
                    'code' => 'Codes',
                    'description' => 'Descriptions',
                ],
                sortColumnString: $request->validated('sort'),
                defaultSort: [
                    'Descriptions' => 'asc',
                ]
            )
            ->smartPaginate()
            ->through(fn(EmployeeStatus $item) => EmployeeStatusResource::make($item));

        return response()->json($statuses);
    }

    /**
     * employee-statuses.store
     */
    public function store(StoreEmployeeStatusRequest $request)
    {
        $validated = $request->validated();

        $latestStatus = EmployeeStatus::orderBy('Codes', 'desc')->first();
        $nextCode = $latestStatus ? str_pad((string) ((int) $latestStatus->Codes + 1), 5, '0', STR_PAD_LEFT) : '00001';

        $status = EmployeeStatus::create([
            'Codes' => $nextCode,
            'Descriptions' => $validated['description'],
        ]);

        return new EmployeeStatusResource($status);
    }

    /**
     * employee-statuses.show
     */
    public function show(EmployeeStatus $employeeStatus)
    {
        return new EmployeeStatusResource($employeeStatus);
    }

    /**
     * employee-statuses.update
     */
    public function update(UpdateEmployeeStatusRequest $request, EmployeeStatus $employeeStatus)
    {
        $validated = $request->validated();

        $data = [
            'Descriptions' => $validated['description'],
        ];

        if (array_key_exists('code', $validated)) {
            $data['Codes'] = $validated['code'];
        }

        $employeeStatus->update($data);

        return new EmployeeStatusResource($employeeStatus);
    }

    /**
     * employee-statuses.destroy
     */
    public function destroy(EmployeeStatus $employeeStatus)
    {
        $employeeStatus->delete();

        return response()->noContent();
    }
}
