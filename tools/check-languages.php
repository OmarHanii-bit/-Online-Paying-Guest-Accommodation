<?php
declare(strict_types=1);

/**
 * Translation catalogue checker.
 *
 * The whole UI is written as t('English source'), so a catalogue is only correct when it covers
 * exactly the keys the code asks for and every placeholder of a key survives in its translation.
 * This script reads the code with PHP's own tokenizer (a regex would mis-read an apostrophe
 * inside a key) and compares what it finds with app/Lang/<code>.php.
 *
 *   php tools/check-languages.php            report and exit non-zero on any defect
 *   php tools/check-languages.php --dump-keys  print the key list as JSON, for regenerating a catalogue
 */

$root = dirname(__DIR__);
$dumpKeys = in_array('--dump-keys', $argv, true);

/**
 * Every t('literal') call in the project, as key => list of "file:line".
 * Only a constant string counts as a key: a dynamic first argument would mean a key built at
 * runtime, which no catalogue can be written for, and that is reported as a defect.
 */
function scanTranslationCalls(string $root): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app', FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
    $files[] = $root . '/public/index.php';
    sort($files);

    $keys = [];
    $dynamic = [];
    foreach ($files as $path) {
        // app/Lang holds catalogues, not call sites, so it is not scanned for t() usage.
        if (str_contains(str_replace('\\', '/', $path), '/app/Lang/')) {
            continue;
        }
        $tokens = token_get_all((string) file_get_contents($path));
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            if (!is_array($token) || $token[0] !== T_STRING || $token[1] !== 't') {
                continue;
            }
            // The name must be followed by '(' and must not be a method call or a definition.
            $previous = findPrevious($tokens, $i);
            if ($previous !== null && is_array($previous) && in_array($previous[0], [T_OBJECT_OPERATOR, T_FUNCTION, T_DOUBLE_COLON], true)) {
                continue;
            }
            $next = findNext($tokens, $i);
            if ($next !== '(') {
                continue;
            }
            $argument = findNext($tokens, $i + 1);
            $line = $token[2];
            $relative = str_replace('\\', '/', substr($path, strlen($root) + 1));
            if (is_array($argument) && $argument[0] === T_CONSTANT_ENCAPSED_STRING) {
                $key = literalValue($argument[1]);
                if ($key === null) {
                    $dynamic[] = $relative . ':' . $line;
                } else {
                    $keys[$key][] = $relative . ':' . $line;
                }
            } else {
                $dynamic[] = $relative . ':' . $line;
            }
        }
    }

    return ['keys' => $keys, 'dynamic' => $dynamic];
}

/**
 * The runtime value of a T_CONSTANT_ENCAPSED_STRING token. The raw token still carries the
 * quotes and the backslashes, so comparing it with what t() actually receives would invent keys
 * that no catalogue can ever answer - an apostrophe inside "your team's inbox" is the common case.
 * Returns null for a double-quoted string that interpolates, which is not a fixed key.
 */
function literalValue(string $raw): ?string
{
    $quote = $raw[0];
    $body = substr($raw, 1, -1);
    if ($quote === "'") {
        return preg_replace('/\\\\(["\'\\\\])/', '$1', $body);
    }
    if (strpbrk($body, '$">{') !== false) {
        return null;
    }
    return stripcslashes($body);
}

function findPrevious(array $tokens, int $index): mixed
{
    for ($i = $index - 1; $i >= 0; $i--) {
        if (is_array($tokens[$i]) && $tokens[$i][0] === T_WHITESPACE) {
            continue;
        }
        return $tokens[$i];
    }
    return null;
}

function findNext(array $tokens, int $index): mixed
{
    $count = count($tokens);
    for ($i = $index + 1; $i < $count; $i++) {
        if (is_array($tokens[$i]) && $tokens[$i][0] === T_WHITESPACE) {
            continue;
        }
        return $tokens[$i];
    }
    return null;
}

/**
 * A comparable fingerprint of the placeholders a format string needs.
 * Numbered arguments are collected in order; a bare %s or %d is counted separately because the
 * project requires every argument to be numbered, so a bare one is a defect in its own right.
 */
function placeholderSignature(string $format): string
{
    preg_match_all('/%(\d+)\$[sd]/', $format, $numbered);
    $numbers = array_unique($numbered[1]);
    sort($numbers, SORT_NUMERIC);
    $bare = preg_match_all('/%[sd]/', $format, $ignored);

    return implode(',', $numbers) . '|bare:' . $bare;
}

$scanned = scanTranslationCalls($root);
$keys = $scanned['keys'];
ksort($keys);

if ($dumpKeys) {
    echo json_encode(array_keys($keys), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
    exit(0);
}

// The list of languages comes from the same function the selector renders, so the checker can
// never drift from the interface it is validating.
require $root . '/app/Core/helpers.php';
$languages = array_keys(available_languages());
$problems = 0;

if ($scanned['dynamic'] !== []) {
    echo 'DYNAMIC KEYS (a catalogue cannot be written for these):', PHP_EOL;
    foreach ($scanned['dynamic'] as $where) {
        echo "  - {$where}\n";
    }
    $problems++;
}

printf("%d distinct UI strings call t().\n", count($keys));

// The English source is the key, so its arguments have to be numbered before any language can
// reorder the sentence; a bare %s is reported against the file that wrote it.
$bareSource = [];
foreach ($keys as $key => $places) {
    if (preg_match('/%[sd]/', $key)) {
        $bareSource[] = $key . '  (' . implode(', ', array_slice($places, 0, 2)) . ')';
    }
}
if ($bareSource !== []) {
    printf("UNNUMBERED ARGUMENTS IN ENGLISH SOURCE (%d):\n", count($bareSource));
    foreach ($bareSource as $item) {
        echo '  - ', $item, "\n";
    }
    $problems++;
}

foreach ($languages as $code) {
    $path = $root . '/app/Lang/' . $code . '.php';
    if (!is_file($path)) {
        printf("MISSING CATALOGUE: %s\n", $path);
        $problems++;
        continue;
    }
    $catalogue = require $path;
    if (!is_array($catalogue)) {
        printf("NOT AN ARRAY: %s\n", $path);
        $problems++;
        continue;
    }

    // English is the source of every key, so its catalogue is empty by design and cannot be
    // measured for coverage; it is still checked for a malformed entry.
    $coverage = $code === 'en' ? [] : array_diff(array_keys($keys), array_keys($catalogue));
    $missing = $coverage;
    $stale = $code === 'en' ? [] : array_diff(array_keys($catalogue), array_keys($keys));
    $empty = [];
    $badPlaceholders = [];
    foreach ($catalogue as $key => $value) {
        if (!is_string($key) || !is_string($value) || $value === '') {
            $empty[] = (string) $key;
            continue;
        }
        // A translation that lost or invented an argument would break t() at render time.
        if (placeholderSignature($key) !== placeholderSignature($value)) {
            $badPlaceholders[] = $key;
        }
    }

    if ($code === 'en') {
        printf("en: the source language, %d entries (empty by design)\n", count($catalogue));
    } else {
        printf("%s: %d of %d strings\n", $code, count($catalogue), count($keys));
    }
    foreach (['missing keys' => $missing, 'keys no code uses' => $stale, 'empty values' => $empty, 'placeholder mismatch' => $badPlaceholders] as $label => $list) {
        if ($list !== []) {
            printf("  %s (%d):\n", $label, count($list));
            foreach (array_slice($list, 0, 12) as $item) {
                echo '    - ', $item, "\n";
            }
            if (count($list) > 12) {
                echo '    … ', count($list) - 12, " more\n";
            }
            $problems++;
        }
    }
}

echo $problems === 0 ? "ALL CATALOGUES COMPLETE\n" : "FOUND {$problems} PROBLEM GROUP(S)\n";
exit($problems === 0 ? 0 : 1);
