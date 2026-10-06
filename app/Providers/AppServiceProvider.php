<?php

namespace App\Providers;

use App\Constants\Constants;
use App\Database\Schema\Grammars\SqlServerLegacyGrammar;
use App\Models\HrisUser;
use App\Services\PermissionService;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\SqlServerConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PermissionService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(function () {
            return Password::min(8)
                ->uncompromised();
        });

        Connection::resolverFor('sqlsrv', function ($connection, $database, $prefix, $config) {
            $conn = new SqlServerConnection($connection, $database, $prefix, $config);
            $grammar = new SqlServerLegacyGrammar($conn);
            $grammar->setTablePrefix($prefix);
            $conn->setSchemaGrammar($grammar);

            return $conn;
        });

        Gate::before(function (HrisUser $user, string $ability) {
            if ($user->isSuperAdmin()) {
                return true;
            }

            return null;
        });

        Builder::macro('apiSort', function (Request $request, array $sortableColumns, string $defaultSort = 'id') {
            $direction = strtolower((string) $request->input('sortDirection')) === 'desc' ? 'desc' : 'asc';
            $sortBy = strtolower((string) $request->input('sortBy', $defaultSort));
            $column = $sortableColumns[$sortBy] ?? $sortableColumns[$defaultSort] ?? $defaultSort;

            return $this->orderBy($column, $direction);
        });

        Builder::macro('apiPaginate', function (Request $request) {
            $perPage = max(1, min((int) $request->input('perPage', Constants::RECORDS_PER_PAGE), 100));

            return $this->paginate($perPage);
        });
    }
}
