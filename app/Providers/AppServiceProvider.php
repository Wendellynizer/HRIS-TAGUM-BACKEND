<?php

namespace App\Providers;

use App\Database\Schema\Grammars\SqlServerLegacyGrammar;
use Illuminate\Database\Connection;
use Illuminate\Database\SqlServerConnection;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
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
    }
}
