<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$file = __DIR__ . '/../.env';
if (!is_file($file)) { fwrite(STDERR, "Copy .env.example to .env and fill in your local settings.\n"); exit(1); }
$env = parse_ini_file($file, false, INI_SCANNER_RAW);
$failures = 0;
function check_local(bool $ok, string $message): void
{
    global $failures;
    echo ($ok ? 'PASS  ' : 'FAIL  ') . $message . PHP_EOL;
    if (!$ok) $failures++;
}

foreach (['pdo_pgsql','openssl','mbstring','curl','fileinfo'] as $extension) {
    check_local(extension_loaded($extension), "PHP extension $extension");
}
$path = realpath($env['UPLOAD_DIR'] ?? '') ?: '';
$path = strtolower(str_replace('\\','/', $path)) . '/';
$private = !empty($env['UPLOAD_DIR']) && $path !== '/' && is_dir($path)
    && !str_starts_with($path, strtolower(str_replace('\\','/',realpath(__DIR__.'/../public'))) . '/')
    && !str_starts_with($path, 'c:/xampp/htdocs/');
// A Windows directory can accept new files even when is_writable() reports false.
$probe = $path . '.blkbox-check-' . bin2hex(random_bytes(12));
$handle = $private ? @fopen($probe, 'xb') : false;
if ($handle) fclose($handle);
check_local($handle && unlink($probe), 'Private writable upload directory outside public and XAMPP htdocs');
check_local(strlen((string)base64_decode($env['ADMIN_MFA_KEY'] ?? '', true)) === 32, 'Admin key format');
check_local(!empty($env['PAYPAL_CLIENT_ID']) && !empty($env['PAYPAL_CLIENT_SECRET']), 'Sandbox settings present (run check-paypal.php separately)');
$host = $env['DB_HOST'] ?? '';
if (!in_array($host, ['localhost', '127.0.0.1','::1'], true)) {
    fwrite(STDERR, "Use a local DB_HOST for this test.\n");
    exit(1);
}
$dsn = 'pgsql:host=' . $host . ';port=' . ($env['DB_PORT'] ?? '5432') . ';dbname=' . ($env['DB_NAME'] ?? '') . ';connect_timeout=5';
$logins = [
    'web_customer' => ['DB_', 'fn_my_orders(integer,integer,integer)'],
    'web_auth' => ['DB_AUTH_', 'sp_record_payment(integer,integer,uuid,text,text,text,numeric,text)'],
    'web_admin' => ['DB_ADMIN_', 'fn_audit_history(text,integer)'],
    'web_worker' => ['DB_WORKER_', 'sp_purge_photos(integer,integer)'],
];
foreach ($logins as $name => [$prefix,$routine]) {
    if (($env[$prefix.'USER'] ?? '') !== $name || empty($env[$prefix.'PASS'])) {
        check_local(false, "Check the local username and password settings for $name");
        continue;
    }
    try {
        $db = new PDO($dsn, $name, $env[$prefix.'PASS'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $stmt = $db->prepare("SELECT current_database() = ? AND current_user = ? AND
            has_schema_privilege('public','USAGE') AND has_function_privilege(?, 'EXECUTE')
            AND NOT has_table_privilege('public.orders','INSERT,UPDATE,DELETE')");
        $stmt->execute([$env['DB_NAME'], $name, 'public.'.$routine]);
        check_local($stmt->fetchColumn() === true, "$name connection and routine access on " . $env['DB_NAME']);
    } catch (Throwable $error) {
        check_local(false, "$name connection or grants. Check DB_NAME, port, password and restore.");
    }
}
exit($failures ? 1 : 0);
