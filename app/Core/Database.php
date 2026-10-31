<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

// The single MySQL connection shared by every model and controller for one request.
// Depends on nothing but the PDO extension and the DB_* environment variables; the
// local XAMPP values are used when a variable is unset.
// connection() opens the handle on first use and reuses it for the rest of the
// request, so callers never build their own PDO object.
// Invariant: it is configured for real prepared statements, so queries elsewhere
// must keep binding their parameters instead of interpolating values.
final class Database
{
    // Null until something actually queries, so a request that touches no SQL never connects.
    private static ?PDO $connection = null;

    // The coordinates a connection is built from: an environment variable wins, and the local
    // XAMPP values stand when it is unset. Diagnostics and tools/doctor.php read them here so
    // there is one place that knows them, not three that can drift apart. The password is
    // deliberately left out - nothing that prints setup state needs to see it.
    public static function settings(): array
    {
        // getenv() gives false for an unset variable, which is what ?: replaces.
        return [
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => getenv('DB_PORT') ?: '3306',
            'name' => getenv('DB_NAME') ?: 'pg_accommodation',
            'user' => getenv('DB_USER') ?: 'root',
        ];
    }

    public static function connection(): PDO
    {
        // A failed connect throws before the assignment, so a later call tries again.
        if (self::$connection === null) {
            $settings = self::settings();
            $dsn = "mysql:host={$settings['host']};port={$settings['port']};dbname={$settings['name']};charset=utf8mb4";
            self::$connection = new PDO($dsn, $settings['user'], getenv('DB_PASS') ?: '', [
                // SQL errors become exceptions and end in the front controller's 500 handler.
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                // Rows are keyed by column name, which is what the models and views expect.
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Off, so the server prepares each statement and bound values cannot alter the SQL.
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }

        return self::$connection;
    }
}
