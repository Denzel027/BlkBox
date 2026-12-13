<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$config = require __DIR__ . '/../app/config/config.php';
$source = realpath(__DIR__ . '/../storage/uploads');
$target = $config['upload_dir'];

if (!is_dir($target) && !mkdir($target, 0750, true)) {
    fwrite(STDERR, "Cannot create $target\n");
    exit(1);
}
if (str_starts_with(realpath($target) . DIRECTORY_SEPARATOR, realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR)) {
    fwrite(STDERR, "UPLOAD_DIR must be outside the project folder\n");
    exit(1);
}

$moved = 0;
$failed = 0;
foreach ($source ? glob($source . '/*.{jpg,png,webp}', GLOB_BRACE) : [] as $file) {
    $copy = $target . '/' . basename($file);
    if ((is_file($copy) || copy($file, $copy)) && hash_file('sha256', $file) === hash_file('sha256', $copy) && unlink($file)) {
        $moved++;
    } else {
        $failed++;
    }
}

echo "Moved: $moved, failed: $failed\n";
exit($failed ? 1 : 0);
