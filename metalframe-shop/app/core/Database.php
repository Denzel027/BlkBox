<?php

class Database
{
    private static array $connections = [];

    public static function connection(string $role = 'customer'): PDO
    {
        if (!isset(self::$connections[$role])) {
            $c = (require __DIR__ . '/../config/config.php')['db'];
            $user = $role === 'auth' ? $c['auth_user'] : $c['user'];
            $pass = $role === 'auth' ? $c['auth_pass'] : $c['pass'];
            $dsn = "pgsql:host={$c['host']};port={$c['port']};dbname={$c['name']}";
            self::$connections[$role] = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }
        return self::$connections[$role];
    }
}
