<?php

namespace App\Providers;

use App\Database\PgsqlConnection;
use Illuminate\Database\Connection;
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
        // Boolean columns break under emulated prepares unless the connection
        // sends 'true'/'false' instead of Laravel's default bool -> int.
        Connection::resolverFor('pgsql', fn ($pdo, $database, $prefix, $config) => new PgsqlConnection($pdo, $database, $prefix, $config));
    }

}
