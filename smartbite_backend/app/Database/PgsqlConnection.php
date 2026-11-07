<?php

namespace App\Database;

use Illuminate\Database\PostgresConnection;

/**
 * Postgres connection that sends booleans as 'true'/'false' strings.
 *
 * Laravel turns every PHP bool into an int before binding. With emulated
 * prepares (enabled in config/database.php for speed over the remote DB) that
 * int is pasted into the SQL as a bare 1, and Postgres refuses it for a
 * boolean column: "column is of type boolean but expression is of type
 * integer". A quoted 'true'/'false' is a valid boolean literal under both
 * emulated and native prepares.
 */
class PgsqlConnection extends PostgresConnection
{
    public function prepareBindings(array $bindings)
    {
        foreach ($bindings as $key => $value) {
            if (is_bool($value)) {
                $bindings[$key] = $value ? 'true' : 'false';
            }
        }

        return parent::prepareBindings($bindings);
    }
}
