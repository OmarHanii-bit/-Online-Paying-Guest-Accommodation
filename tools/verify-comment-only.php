<?php
/**
 * Proves that a comment pass left the executable code untouched.
 *
 * For every tracked PHP file under app/ and public/, the version staged in git's
 * index and the working copy are reduced to canonical digests by
 * tools/code-digest.php. Identical digests mean only comments and layout differ;
 * a mismatch names the file so an accidental code edit can be found before it is
 * committed. Stage the uncommented code first, then write comments, so the index
 * holds the baseline being compared against.
 *
 * Usage: php tools/verify-comment-only.php
 * Exit code 0 when every file passes, 1 otherwise.
 */

declare(strict_types=1);

require __DIR__ . '/code-digest.php';

$root = trim((string) shell_exec('git rev-parse --show-toplevel'));
if ($root === '' || !is_dir($root)) {
    fwrite(STDERR, "not inside a git repository\n");
    exit(2);
}

$listed = (string) shell_exec(
    'git -C ' . escapeshellarg($root) . ' ls-files app public'
);
$files = array_values(array_filter(
    explode("\n", trim($listed)),
    static fn (string $f): bool => str_ends_with($f, '.php')
));
sort($files);

if ($files === []) {
    fwrite(STDERR, "no tracked PHP files found under app/ or public/\n");
    exit(2);
}

$failures = [];
foreach ($files as $file) {
    $committed = (string) shell_exec(
        'git -C ' . escapeshellarg($root) . ' show ' . escapeshellarg(':' . $file)
    );
    $working = (string) file_get_contents($root . '/' . $file);
    $same = code_digest($committed) === code_digest($working);
    if (!$same) {
        $failures[] = $file;
    }
    printf("%-4s %s\n", $same ? 'pass' : 'FAIL', $file);
}

printf(
    "\n%d files compared, %d with changed executable code. %s\n",
    count($files),
    count($failures),
    $failures === [] ? 'ALL PASS' : 'FAIL'
);
exit($failures === [] ? 0 : 1);
