<?php

namespace App\Mixins;

use Closure;
use App\Constants\Constants;
use Illuminate\Support\Number;
use Illuminate\Database\Eloquent\Builder;

class QueryMixins
{
    public function smartPaginate(): Closure
    {
        return function (
            int $defaultPerPage = Constants::RECORDS_PER_PAGE,
            int $maxPerPage = Constants::MAX_PER_PAGE
        ) {

            /** @var Builder $this */
            $perPage = Number::clamp(
                request()->integer('per_page', $defaultPerPage),
                Constants::MIN_PER_PAGE,
                $maxPerPage
            );

            return $this->paginate($perPage)->withQueryString();
        };
    }

    public function applySearch(): Closure
    {
        return function (array $searchableColumns, ?string $term = null, string $param = 'search') {
            /** @var Builder $this */
            $term = $term ?? request()->input($param);

            if (blank($term) || empty($searchableColumns)) return $this;

            return $this->where(function (Builder $query) use ($searchableColumns, $term) {
                $model = $this->getModel();

                foreach ($searchableColumns as $column) {
                    if (str_contains($column, '.')) {
                        [$relation, $relColumn] = explode('.', $column, 2);

                        if (method_exists($model, $relation)) {
                            // Handle relationship search: 'author.name' -> whereHas('author', ...)
                            $query->orWhereHas($relation, function (Builder $q) use ($relColumn, $term) {
                                $q->where($relColumn, 'LIKE', "{$term}%");
                            });
                            continue;
                        }
                    }

                    $query->orWhere($column, 'LIKE', "{$term}%");
                }
            });
        };
    }


    public function applySort(): Closure
    {
        return function (array $allowedColumns, ?string $sortColumnString, array $defaultSort = []) {
            /** @var Builder $this */
            // intersect allowed and current sort columns passed
            $sortColumns = collect(explode(',', $sortColumnString ?? ''))
                ->map('trim')
                ->filter(fn($col) => array_key_exists(ltrim($col, '-'), $allowedColumns));


            if ($sortColumns->isEmpty()) {
                foreach ($defaultSort as $column => $direction) {
                    is_int($column)
                        ? $this->orderBy($direction, 'asc')
                        : $this->orderBy($column, $direction);
                }
            }


            foreach ($sortColumns as $column) {

                $direction = str_starts_with($column, '-') ? 'desc' : 'asc';

                $dbColumn = $allowedColumns[ltrim($column, '-')];

                $wrapped = $this->getGrammar()->wrap($dbColumn); // iwas SQL error kuno
                $this->orderByRaw("LTRIM({$wrapped}) {$direction}");
            }



            return $this;
        };
    }
}
