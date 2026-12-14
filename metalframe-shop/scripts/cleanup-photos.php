<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$config = require __DIR__ . '/../app/config/config.php';
$db = $config['db'];
$directory = $config['upload_dir'];

if (!is_dir($directory)) {
    fwrite(STDERR, "Upload directory not found: $directory\n");
    exit(1);
}

$pdo = new PDO(
    "pgsql:host={$db['host']};port={$db['port']};dbname={$db['name']}",
    $db['worker_user'],
    $db['worker_pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$purge = $pdo->prepare('CALL public.sp_purge_photos(:grace, 500, NULL)');
$purge->execute([':grace' => $config['photo_grace_seconds']]);
$removed = $purge->fetchColumn();

$complete = $pdo->prepare('CALL public.sp_complete_photo_file(:id)');
$deleted = 0;
$failed = 0;
foreach ($pdo->query('SELECT * FROM public.fn_pending_photo_files()')->fetchAll() as $entry) {
    $file = $directory . '/' . basename($entry['file_path']);
    if (is_file($file) && !unlink($file)) {
        $failed++;
        continue;
    }
    $complete->execute([':id' => $entry['queue_id']]);
    $deleted++;
}

echo "Photos removed: $removed, files completed: $deleted, files failed: $failed\n";
exit($failed ? 1 : 0);
