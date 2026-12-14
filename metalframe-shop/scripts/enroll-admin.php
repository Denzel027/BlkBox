<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../app/helpers/admin_factor.php';

if (!in_array($argc, [3,4], true) || ($argc === 4 && $argv[3] !== '--qr') || !filter_var($argv[2], FILTER_VALIDATE_EMAIL)) {
    exit("Usage: php enroll-admin.php username email [--qr]\n");
}
$encryptionKey = factor_key();
$config = (require __DIR__ . '/../app/config/config.php')['db'];
$db = new PDO("pgsql:host={$config['host']};port={$config['port']};dbname={$config['name']}",
    'metalframe_maintenance', getenv('PGPASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->beginTransaction();
$db->exec('SET LOCAL ROLE metalframe_owner');
$name = strtolower(trim($argv[1]));
if ($name === '') throw new RuntimeException('Username required.');
$stmt = $db->prepare('SELECT kind, id, display_name FROM public.fn_login_identity(?)');
$stmt->execute([$name]);
$matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (!$matches) {
    fwrite(STDERR, "New dashboard password (stdin): ");
    $password = rtrim((string)fgets(STDIN), "\r\n");
    if (strlen($password) < 12) throw new RuntimeException('Supply a password of at least 12 characters on stdin.');
    $stmt = $db->prepare('CALL public.sp_create_admin(?,?,?,NULL)');
    $stmt->execute([$name,$argv[2],password_hash($password, PASSWORD_DEFAULT)]);
    $id = $stmt->fetchColumn();
} elseif (count($matches) === 1 && $matches[0]['kind'] === 'admin') {
    $id = $matches[0]['id'];
    $stmt = $db->prepare('SELECT email FROM public.fn_get_login_admin(?)');
    $stmt->execute([$matches[0]['display_name']]);
    if (strcasecmp((string)$stmt->fetchColumn(), $argv[2]) !== 0) throw new RuntimeException('Email does not match existing admin.');
} else {
    throw new RuntimeException('Login identifier already in use.');
}
$stmt = $db->prepare('SELECT public.fn_factor_seed(?)');
$stmt->execute([$id]);
if ($stmt->fetchColumn()) throw new RuntimeException('Admin already enrolled.');
$seed = random_bytes(20);
$bits = '';
foreach (unpack('C*', $seed) as $byte) $bits .= sprintf('%08b', $byte);
$base32 = '';
foreach (str_split($bits, 5) as $chunk) $base32 .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[bindec($chunk)];
if (in_array('--qr', $argv, true)) {
    $qr = proc_open(['python', '-c', 'import sys,qrcode; q=qrcode.QRCode(); q.add_data(sys.stdin.read()); q.make(); q.print_ascii(tty=False)'],
        [['pipe','r'], STDOUT, STDERR], $pipes);
    if (is_resource($qr)) {
        fwrite($pipes[0], 'otpauth://totp/BLKBOX:' . rawurlencode($name) . '?issuer=BLKBOX&secret=' . $base32);
        fclose($pipes[0]);
        proc_close($qr);
    }
}
fwrite(STDERR, "Authenticator setup key for BLKBOX / $name (time-based, 6 digits): $base32\nEnter the current code: ");
$step = factor_step($seed, trim((string)fgets(STDIN)));
if ($step === null) throw new RuntimeException('Code did not match. Enrollment cancelled.');
$iv = random_bytes(12);
$cipher = openssl_encrypt($seed, 'aes-256-gcm', $encryptionKey, OPENSSL_RAW_DATA, $iv, $tag, (string)$id);
if ($cipher === false) throw new RuntimeException('Encryption failed.');
$codes = [];
for ($i = 0; $i < 8; ++$i) $codes[] = bin2hex(random_bytes(12));
$hashes = array_map(fn($c) => hash('sha256', $c), $codes);
$stmt = $db->prepare('CALL public.sp_enroll_factor(?,?,?,CAST(? AS text[]))');
$stmt->execute([$id,base64_encode($iv.$tag.$cipher),$step,'{'.implode(',', $hashes).'}']);
$db->commit();
echo "Save these single-use recovery codes privately:\n", implode("\n", $codes), "\n";
