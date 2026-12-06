<?php
require_once __DIR__ . '/../app/core/Database.php';

try {
    Database::connection();
    echo 'DB connection OK';
} catch (Throwable $e) {
    http_response_code(500);
    echo 'DB connection failed: ' . htmlspecialchars($e->getMessage());
}

$title = "Bildow Print LLC";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title) ?></title>
</head>
<body>
  <h1>Turn Your Memories Into Metal.</h1>
</body>
</html>
