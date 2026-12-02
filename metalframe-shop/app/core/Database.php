<?php
// One shared PostgreSQL connection. Use: $pdo = Database::connection();

class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $c = (require __DIR__ . '/../config/config.php')['db'];
            $dsn = "pgsql:host={$c['host']};port={$c['port']};dbname={$c['name']}";
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }
        return self::$pdo;
    }
}
