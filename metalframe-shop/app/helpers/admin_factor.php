<?php

function factor_key(): string
{
    $settings = parse_ini_file(__DIR__ . '/../../.env', false, INI_SCANNER_RAW);
    $key = base64_decode($settings['ADMIN_MFA_KEY'] ?? '', true);
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('Configure a 32-byte base64 ADMIN_MFA_KEY.');
    }
    return $key;
}

function factor_step(string $seed, string $code): ?int
{
    $now = intdiv(time(), 30);
    foreach ([$now, $now - 1, $now + 1] as $step) {
        $digest = hash_hmac('sha1', pack('N2', 0, $step), $seed, true);
        $offset = ord($digest[19]) & 15;
        $number = unpack('N', substr($digest, $offset, 4))[1] & 0x7fffffff;
        if (hash_equals(sprintf('%06d', $number % 1000000), $code)) {
            return $step;
        }
    }
    return null;
}

function verify_admin_factor(PDO $db, int $id, string $code): bool
{
    $step = $recovery = null;
    if (preg_match('/^[0-9]{6}$/D', $code)) {
        $stmt = $db->prepare('SELECT public.fn_factor_seed(?)');
        $stmt->execute([$id]);
        $box = base64_decode((string)$stmt->fetchColumn(), true);
        if (!$box || strlen($box) < 29) return false;
        $seed = openssl_decrypt(substr($box, 28), 'aes-256-gcm', factor_key(), OPENSSL_RAW_DATA,
            substr($box, 0, 12), substr($box, 12, 16), (string)$id);
        if ($seed === false) throw new RuntimeException('Cannot decrypt admin factor.');
        $step = factor_step($seed, $code);
        if ($step === null) return false;
    } elseif (preg_match('/^[0-9a-f]{24}$/iD', $code)) {
        $recovery = hash('sha256', strtolower($code));
    } else {
        return false;
    }
    $stmt = $db->prepare('CALL public.sp_consume_factor(?, ?, ?, NULL)');
    $stmt->execute([$id, $step, $recovery]);
    return (bool)$stmt->fetchColumn();
}
