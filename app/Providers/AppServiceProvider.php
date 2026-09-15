<?php

namespace App\Providers;

use App\Database\Schema\Grammars\SqlServerLegacyGrammar;
use App\Models\HrisUser;
use App\Services\PermissionService;
use Illuminate\Database\Connection;
use Illuminate\Database\SqlServerConnection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
    }
}
