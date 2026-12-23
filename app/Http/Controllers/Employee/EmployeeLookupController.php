<?php

namespace App\Http\Controllers\Employee;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Http\Resources\Lookups\EmployeeLookupResource;
use App\Models\PersonalInfo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EmployeeLookupController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'not_appointed' => ['nullable', 'in:true,false,1,0'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? Constants::RECORDS_PER_PAGE);
        $search = trim((string) ($validated['search'] ?? ''));
        $notAppointed = $request->boolean('not_appointed');

        $employees = PersonalInfo::query()
            ->select([
                'ControlNo',
                'Surname',
                'Firstname',
                'MIddlename',
                'BirthDate',
            ])
            ->with('latestService:xService.PMID,xService.ControlNo,xService.FromDate,xService.Designation')
            ->when($search !== '', fn(Builder $query) => $this->applySearch($query, $search))
            ->when($notAppointed, fn(Builder $query) => $this->applyNotAppointedFilter($query))
            ->orderBy('Surname')
            ->orderBy('Firstname')
            ->orderBy('ControlNo')
            ->cursorPaginate($perPage);

        return EmployeeLookupResource::collection($employees);
    }

    private function applyNotAppointedFilter(Builder $query): void
    {
        $today = now()->toDateString();

        $query->whereDoesntHave('services', function (Builder $serviceQuery) use ($today): void {
            $serviceQuery->where(function (Builder $dateQuery) use ($today): void {
                $dateQuery->where(fn(Builder $current) => $current
                    ->where('FromDate', '<=', $today)
                    ->where('ToDate', '>=', $today))
                    ->orWhere('FromDate', '>', $today);
            });
        });
    }

    private function applySearch(Builder $query, string $search): void
    {
        if (str_contains($search, ',')) {
            [$surname, $firstname] = array_map('trim', explode(',', $search, 2));

            $query->when($surname !== '', fn(Builder $q) => $q->where('Surname', 'like', "%{$surname}%"))
                ->when($firstname !== '', fn(Builder $q) => $q->where('Firstname', 'like', "%{$firstname}%"));

            return;
        }

        $terms = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($terms as $term) {
            $query->where(function (Builder $q) use ($term): void {
                $q->where('ControlNo', 'like', "%{$term}%")
                    ->orWhere('Surname', 'like', "%{$term}%")
                    ->orWhere('Firstname', 'like', "%{$term}%")
                    ->orWhere('MIddlename', 'like', "%{$term}%");
            });
        }
    }
}
