<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use Throwable;

// Names the cause of a failure that comes from the machine rather than from the code, and says
// what to type about it. Every message here was produced by running the real error against a
// live server, because a diagnosis invented from a documentation table is the one thing worse
// than no diagnosis.
// forError() returns null for anything it does not recognise, so a genuine bug is never
// dressed up as a setup problem: only the front controller's catch block and tools/doctor.php
// call it, and neither renders the setup page for an unrecognised error.
// Invariant: nothing here depends on the database being reachable, and no method of this class
// throws. A broken database is the main thing being reported, and a reporter that needed it - or
// that failed while describing it - would leave the blank page this class exists to replace.
final class Diagnostics
{
    // Which migration file introduces which column or table, so the advice names a real file
    // instead of a guess. Keys are the SQL identifiers the server complains about.
    private const INTRODUCED_BY = [
        'currency' => '002_add_listing_currency.sql',
        'listing_ratings' => '003_add_listing_ratings.sql',
        'user_preferences' => '004_add_user_preferences.sql',
        'saved_searches' => '005_add_saved_searches.sql',
        'language' => '006_add_user_language.sql',
    ];

    // Everything the app queries on a correctly built database, each with the file that adds it.
    // 'reserved' is a value inside listings.status rather than a column, so it is checked against
    // the column type; migration 001 appends it to the ENUM.
    private const TABLES = ['users', 'listings', 'listing_photos', 'interests', 'listing_ratings', 'user_preferences', 'saved_searches'];
    private const MIGRATION_PROOF = [
        ['table' => 'listings', 'column' => 'status', 'needs' => 'reserved', 'file' => '001_add_reserved_listing_status.sql'],
        ['table' => 'listings', 'column' => 'currency', 'needs' => null, 'file' => '002_add_listing_currency.sql'],
        ['table' => 'listing_ratings', 'column' => null, 'needs' => null, 'file' => '003_add_listing_ratings.sql'],
        ['table' => 'user_preferences', 'column' => null, 'needs' => null, 'file' => '004_add_user_preferences.sql'],
        ['table' => 'saved_searches', 'column' => null, 'needs' => null, 'file' => '005_add_saved_searches.sql'],
        ['table' => 'user_preferences', 'column' => 'language', 'needs' => null, 'file' => '006_add_user_language.sql'],
    ];

    /**
     * The cause, the evidence and the remedy for one throwable, or null when the failure is not
     * about the setup. 'detail' carries the server's own words and is printed only when the app
     * is told it is running on a development machine.
     */
    public static function forError(Throwable $error): ?array
    {
        $message = $error->getMessage();
        // PDOException keeps the driver's own number, which is the reliable half of the pair:
        // the SQLSTATE class is shared by several different faults.
        $number = $error instanceof PDOException ? (int) ($error->errorInfo[1] ?? 0) : 0;
        $setup = Database::settings();
        $database = $setup['name'];

        return match (true) {
            $number === 1054 || str_contains($message, 'Unknown column') => self::missingColumn($message, $database),
            $number === 1146 || str_contains($message, 'doesn\'t exist') => self::missingTable($message, $database),
            $number === 1049 => [
                'label' => "The database \"{$database}\" does not exist on the server.",
                'detail' => $message,
                'fix' => "Create it and load the schema, or point DB_NAME at a database that already exists:\n"
                    . "  mysql -u {$setup['user']} --protocol=tcp -e \"CREATE DATABASE IF NOT EXISTS {$database} CHARACTER SET utf8mb4\"\n"
                    . "  mysql -u {$setup['user']} --protocol=tcp {$database} < database/schema.sql",
            ],
            $number === 1045 || $number === 1044 || str_contains($message, 'Access denied') => [
                'label' => "The server rejected the account \"{$setup['user']}\".",
                'detail' => $message,
                'fix' => "Set DB_USER and DB_PASS to a MySQL account that can use the database, then reload the page.\n"
                    . "  XAMPP's own phpMyAdmin > User accounts lists what exists on this machine.\n"
                    . "  To give the current account access:\n"
                    . "  mysql -u root -e \"GRANT ALL ON {$database}.* TO '{$setup['user']}'@'localhost'; FLUSH PRIVILEGES\"",
            ],
            $number === 2002 || str_contains($message, 'Connection refused') || str_contains($message, 'getaddrinfo') => self::unreachable($message, $setup),
            str_contains($message, 'could not find driver') => [
                'label' => 'PHP has no MySQL driver, so it cannot open a database connection at all.',
                'detail' => $message,
                'fix' => "In the php.ini that this PHP actually uses (check with: php --ini), remove the ';' from:\n"
                    . "  extension=pdo_mysql\n"
                    . "then restart the server. XAMPP ships the extension; a plain PHP build usually does not.",
            ],
            default => null,
        };
    }

    /**
     * The setup state as a list of {name, ok, fix} rows: one per prerequisite the app can check
     * for itself. Every row is independent, so a machine with three problems reports three, which
     * is faster than fixing and re-running one at a time.
     */
    public static function environment(): array
    {
        $setup = Database::settings();
        $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);

        $checks = [[
            'name' => 'PHP 8.2 or newer',
            'ok' => PHP_VERSION_ID >= 80200,
            'fix' => 'The app is written for PHP 8.2; this build is ' . PHP_VERSION . '. Install 8.2 or newer, or point the task at a different php binary.',
        ], [
            'name' => 'pdo_mysql extension',
            'ok' => extension_loaded('pdo_mysql'),
            'fix' => 'Enable extension=pdo_mysql in the php.ini this PHP uses (see: php --ini), then restart.',
        ]];

        // One connection attempt serves the next three rows; a server that is down would fail
        // them all identically, and repeating the timeout three times helps nobody.
        $connection = null;
        $serverProblem = null;
        try {
            $connection = new PDO(
                "mysql:host={$setup['host']};port={$setup['port']};charset=utf8mb4",
                $setup['user'],
                Database::password(),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
            );
        } catch (PDOException $error) {
            // Reporting an unreachable server is the whole point of this function, so the
            // exception is turned into a row instead of being allowed to end the run.
            $serverProblem = self::forError($error) ?? ['label' => $error->getMessage(), 'fix' => 'See the server error log.'];
        }

        $checks[] = [
            'name' => "Database server at {$setup['host']}:{$setup['port']}",
            'ok' => $connection !== null,
            'fix' => $serverProblem['fix'] ?? 'Start the database server (in XAMPP: the MySQL row, Start).',
        ];

        $checks[] = self::schemaCheck($connection, $setup);
        $photoDirectory = defined('APP_PUBLIC_DIR') ? APP_PUBLIC_DIR : $root . '/public';
        $checks[] = self::photosCheck($photoDirectory);

        return $checks;
    }

    /**
     * Does the configured database hold every table and column the code reads?
     * This is the row that catches a schema built before a feature landed - the failure that
     * looks like "login does nothing", because the pages a guest sees need no query.
     */
    private static function schemaCheck(?PDO $connection, array $setup): array
    {
        $database = $setup['name'];
        $apply = 'mysql -u ' . $setup['user'] . ' --protocol=tcp ' . $database . ' < ';
        // Built by concatenation, because the shell variable in the loop would otherwise be read
        // as a PHP one.
        $fix = "Rebuild or upgrade it, from the project folder:\n"
            . '  new database: ' . $apply . "database/schema.sql\n"
            . '  keep the rows: for f in database/migrations/*.sql; do ' . $apply . '$f; done';

        if ($connection === null) {
            // Repeating the connect failure here would state it twice without adding anything.
            return ['name' => "Database \"{$database}\" schema", 'ok' => false, 'fix' => 'Cannot be read until the server answers - see the row above.'];
        }

        // Asked of information_schema rather than by running the app's own queries: one round trip
        // reports every gap at once, and a missing table would otherwise hide the ones after it.
        // The schema name is passed in because this connection has no database selected - it is
        // the server-level handle, which is also what lets the check answer about a database
        // that does not exist at all.
        try {
            // A name that is not on the server has no schema worth describing, and ten rows of
            // "table missing" would bury the one fact that matters: DB_NAME is wrong, or this
            // account cannot see that database.
            $visible = $connection->prepare('SELECT 1 FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ? LIMIT 1');
            $visible->execute([$database]);
            if (!$visible->fetchColumn()) {
                return ['name' => "Database \"{$database}\" schema", 'ok' => false, 'fix' =>
                    "Nothing called \"{$database}\" is on the server, or the account cannot see it. Check DB_NAME.\n"
                    . '  mysql -u ' . $setup['user'] . " --protocol=tcp -e \"CREATE DATABASE IF NOT EXISTS {$database} CHARACTER SET utf8mb4\"\n"
                    . '  ' . $apply . "database/schema.sql"];
            }

            $present = [];
            $tables = $connection->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?');
            $tables->execute([$database]);
            foreach ($tables->fetchAll(PDO::FETCH_COLUMN) as $table) {
                $present[$table] = true;
            }
            $columns = [];
            $types = [];
            $statement = $connection->prepare('SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ?');
            $statement->execute([$database]);
            foreach ($statement->fetchAll() as $row) {
                $columns[$row['TABLE_NAME'] . '.' . $row['COLUMN_NAME']] = true;
                $types[$row['TABLE_NAME'] . '.' . $row['COLUMN_NAME']] = $row['COLUMN_TYPE'];
            }
        } catch (PDOException $error) {
            // This function is called from inside the front controller's catch block, so a throw
            // here would end the request with nothing on screen - the failure it was meant to
            // explain, replaced by a blank page.
            $cause = self::forError($error) ?? ['label' => $error->getMessage(), 'fix' => 'See the server error log.'];

            return ['name' => "Database \"{$database}\" schema", 'ok' => false, 'fix' => $cause['label'] . "\n" . $cause['fix']];
        }

        // One line per gap, each naming the file that fills it, so a half-built database is
        // described instead of guessed at. A table added by a migration is reported once, by
        // that migration, because applying it keeps the rows already stored.
        $addedByMigration = array_column(array_filter(self::MIGRATION_PROOF, static fn (array $p): bool => $p['column'] === null), 'table');
        $gaps = [];
        foreach (self::TABLES as $table) {
            if (!isset($present[$table]) && !in_array($table, $addedByMigration, true)) {
                $gaps[] = "table {$table} (database/schema.sql)";
            }
        }
        foreach (self::MIGRATION_PROOF as $proof) {
            $key = $proof['table'] . '.' . $proof['column'];
            if ($proof['column'] === null) {
                $absent = !isset($present[$proof['table']]);
                $what = 'table ' . $proof['table'];
            } elseif ($proof['needs'] === null) {
                $absent = !isset($columns[$key]);
                $what = "column {$key}";
            } else {
                $absent = !str_contains((string) ($types[$key] ?? ''), $proof['needs']);
                $what = "'{$proof['needs']}' in {$key}";
            }
            if ($absent) {
                $gaps[] = "{$what} (database/migrations/{$proof['file']})";
            }
        }

        if ($gaps !== []) {
            return [
                'name' => "Database \"{$database}\" schema",
                'ok' => false,
                'fix' => 'Missing: ' . implode(', ', $gaps) . "\n" . $fix,
            ];
        }

        return ['name' => "Database \"{$database}\" schema", 'ok' => true, 'fix' => ''];
    }

    /**
     * Can listings write their photos? A read-only folder fails only once somebody uploads,
     * so it is checked here instead of waiting for the request that cannot store its files.
     */
    private static function photosCheck(string $publicDirectory): array
    {
        $directory = $publicDirectory . '/uploads';
        $probe = $directory . '/.write-test';
        // A file is really written and removed, because is_writable() answers false for this
        // folder on Windows even after it accepts the write - the probe is the only trustworthy
        // answer. The @ is not a silenced failure: the result of the write is the report.
        $exists = is_dir($directory);
        $written = $exists && @file_put_contents($probe, 'probe') !== false;
        if ($written) {
            unlink($probe);
        }

        return [
            'name' => 'public/uploads is writable',
            'ok' => $written,
            'fix' => $exists
                ? "Give the web server's Windows account Modify permission on public\\uploads (right-click > Properties > Security), then reload."
                : "Create the folder: mkdir public\\uploads",
        ];
    }

    // The 1054 message names the column, which is exactly what identifies the migration.
    private static function missingColumn(string $message, string $database): array
    {
        preg_match("/Unknown column '([^']+)'/", $message, $matched);
        $column = $matched[1] ?? '';
        $file = self::INTRODUCED_BY[$column] ?? '';

        return [
            'label' => $column === ''
                ? 'The database is missing a column the app reads.'
                : "The database is missing the \"{$column}\" column the app reads.",
            'detail' => $message,
            'fix' => $file === ''
                ? "Rebuild the schema, then apply every migration: database/schema.sql and database/migrations/001-006.sql, against {$database}."
                : "Apply the migration that adds it:\n  mysql -u root --protocol=tcp {$database} < database/migrations/{$file}",
        ];
    }

    private static function missingTable(string $message, string $database): array
    {
        preg_match("/Table '(?:[^']+\.){1,2}([^']+)'/", $message, $matched);
        $table = $matched[1] ?? '';
        $file = self::INTRODUCED_BY[$table] ?? '';

        return [
            'label' => $table === ''
                ? 'The database is missing a table the app reads.'
                : "The database is missing the \"{$table}\" table the app reads.",
            'detail' => $message,
            'fix' => $file === ''
                ? "Load database/schema.sql into {$database}, then apply database/migrations/001-006.sql."
                : "Apply the migration that creates it:\n  mysql -u root --protocol=tcp {$database} < database/migrations/{$file}\n"
                . "(database/schema.sql also creates it, for a database that is being built from nothing.)",
        ];
    }

    private static function unreachable(string $message, array $setup): array
    {
        $where = $setup['host'] . ':' . $setup['port'];

        if (str_contains($message, 'getaddrinfo')) {
            return [
                'label' => "The database host \"{$setup['host']}\" cannot be resolved.",
                'detail' => $message,
                'fix' => "Set DB_HOST to a name or address this machine can resolve; it is currently {$setup['host']} (127.0.0.1 is the usual value).",
            ];
        }

        return [
            'label' => "The database server is not reachable at {$where}, so nothing could be read.",
            'detail' => $message,
            'fix' => "Start it, then reload this page.\n"
                . "  XAMPP: the Control Panel, MySQL row, Start.\n"
                . "  Already running elsewhere? Set DB_HOST and DB_PORT; right now they are {$where}.",
        ];
    }
}
