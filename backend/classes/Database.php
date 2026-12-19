<?php
declare(strict_types=1);

final class Database
{
    public static function connect(): mysqli
    {
        $config = require __DIR__ . '/../config/database.php';
        if ($config['password'] === '' && !in_array($config['host'], ['localhost','127.0.0.1','::1'], true)) throw new RuntimeException('Database password is not configured.');
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli($config['host'], $config['username'], $config['password'], $config['database'], $config['port']);
        $db->set_charset('utf8mb4');
        return $db;
    }
}
