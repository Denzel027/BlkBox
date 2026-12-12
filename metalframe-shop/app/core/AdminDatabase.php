<?php
// Admin-only connection (role_admin). Reads DB_ADMIN_USER / DB_ADMIN_PASS from .env.
class AdminDatabase
{
    private static ?PDO $pdo = null;

    public static function connection(int $adminId): PDO
    {
        if (self::$pdo === null) {
            $env = parse_ini_file(__DIR__ . '/../../.env');
            if (!$env || empty($env['DB_ADMIN_USER'])) {
                throw new RuntimeException('DB_ADMIN_USER is missing in .env');
            }
            $dsn = "pgsql:host={$env['DB_HOST']};port={$env['DB_PORT']};dbname={$env['DB_NAME']}";
            $pdo = new PDO($dsn, $env['DB_ADMIN_USER'], $env['DB_ADMIN_PASS'] ?? '', [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $stmt = $pdo->prepare("SELECT set_config('metalframe.admin_id', :id, false)");
            $stmt->execute([':id' => (string) $adminId]);
            self::$pdo = $pdo;
        }
        return self::$pdo;
    }
}
