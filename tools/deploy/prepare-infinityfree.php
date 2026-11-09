<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$output = $root . '/build/infinityfree';

if (file_exists($output)) {
    fwrite(STDERR, "Output already exists: {$output}\nMove or rename it before building again.\n");
    exit(1);
}

mkdir($output, 0777, true);
mkdir($output . '/htdocs', 0777, true);
mkdir($output . '/config', 0777, true);

copyTree($root . '/app', $output . '/app');
copyTree($root . '/public', $output . '/htdocs', true);
if (!copy($root . '/config/database.example.php', $output . '/config/database.php')) {
    throw new RuntimeException('Unable to create the database configuration template.');
}

echo "InfinityFree upload files created at: {$output}\n";
echo "Edit config/database.php with the hosting database details before uploading.\n";
echo "Upload app/ and config/ beside the remote htdocs/ folder; upload the contents of htdocs/ into htdocs/.\n";

function copyTree(string $source, string $destination, bool $publicRoot = false): void
{
    if (!is_dir($destination) && !mkdir($destination, 0777, true) && !is_dir($destination)) {
        throw new RuntimeException("Unable to create directory: {$destination}");
    }

    $entries = scandir($source);
    if ($entries === false) {
        throw new RuntimeException("Unable to read directory: {$source}");
    }

    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }

        $from = $source . DIRECTORY_SEPARATOR . $entry;
        $to = $destination . DIRECTORY_SEPARATOR . $entry;

        if ($publicRoot && $entry === 'uploads') {
            $uploadRules = $from . DIRECTORY_SEPARATOR . '.htaccess';
            if (is_file($uploadRules)) {
                if (!mkdir($to, 0777, true) && !is_dir($to)) {
                    throw new RuntimeException("Unable to create uploads directory: {$to}");
                }
                if (!copy($uploadRules, $to . DIRECTORY_SEPARATOR . '.htaccess')) {
                    throw new RuntimeException("Unable to copy upload rules: {$uploadRules}");
                }
            }
            continue;
        }

        if (is_dir($from)) {
            copyTree($from, $to);
        } elseif (!copy($from, $to)) {
            throw new RuntimeException("Unable to copy file: {$from}");
        }
    }
}
