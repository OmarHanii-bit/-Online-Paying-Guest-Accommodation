<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Diagnostics;

/**
 * Setup doctor: asks the machine the five questions the app would ask before it can serve a page,
 * then prints the answers.
 *
 *   php tools/doctor.php
 *
 * Run it after cloning, before the first login attempt, and again whenever something fails that
 * worked yesterday. It exits 0 when every row passes and 1 otherwise, so a VS Code task can gate
 * on it. The same checks build the setup page a browser gets when a request fails, which is why
 * neither of them reads the database directly - both go through Diagnostics.
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) return;
    $path = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) require $path;
});

$setup = Database::settings();
echo "Online Paying Guest Accommodation - setup check\n";
printf("  database  %s@%s:%s, database name \"%s\"\n", $setup['user'], $setup['host'], $setup['port'], $setup['name']);
printf("  php       %s (%s)\n\n", PHP_VERSION, PHP_BINARY);

// Flat, not a box-drawing glyph: this runs in whatever console VS Code hands it, and a codepage
// that cannot print a tick should mangle the symbol, never the verdict.
$failures = [];
foreach (Diagnostics::environment() as $row) {
    printf("  [%s] %s\n", $row['ok'] ? 'OK  ' : 'FAIL', $row['name']);
    if (!$row['ok']) {
        $failures[] = $row;
        foreach (explode("\n", trim($row['fix'])) as $line) {
            echo "         $line\n";
        }
    }
}

if ($failures === []) {
    echo "\nEverything the app needs is in place. Start the server and open the site.\n";
    exit(0);
}

printf("\n%d of the checks above need attention. Each fix is a command to run from the project folder.\n", count($failures));
exit(1);
