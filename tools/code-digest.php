<?php
/**
 * Canonical digest of a PHP file's executable code.
 *
 * Tokenizes the source, drops comments and open/close tags, and collapses
 * whitespace, so two files that differ only in comments and layout hash to the
 * same value. Anything that changes behaviour changes the value. Used by
 * tools/verify-comment-only.php to prove a documentation pass was comment-only.
 *
 * Usage: php tools/code-digest.php <file> [<file> ...]
 */

declare(strict_types=1);

function code_digest(string $code): string
{
    $parts = [];
    foreach (token_get_all($code) as $token) {
        if (is_array($token)) {
            if (in_array($token[0], [T_COMMENT, T_DOC_COMMENT, T_OPEN_TAG, T_CLOSE_TAG], true)) {
                continue;
            }
            $parts[] = $token[0] === T_WHITESPACE ? ' ' : $token[1];
        } else {
            $parts[] = $token;
        }
    }

    return hash('sha256', trim((string) preg_replace('/\s+/', ' ', implode('', $parts))));
}

if (realpath((string) ($argv[0] ?? '')) === __FILE__) {
    if ($argc < 2) {
        fwrite(STDERR, "usage: php tools/code-digest.php <file> ...\n");
        exit(2);
    }
    foreach (array_slice($argv, 1) as $file) {
        if (!is_file($file)) {
            fwrite(STDERR, "missing: $file\n");
            exit(2);
        }
        printf("%s  %s\n", code_digest((string) file_get_contents($file)), $file);
    }
}
