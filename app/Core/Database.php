<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

class Database
{
    private static $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $driver = strtolower(Env::get('DB_DRIVER', 'mysql'));
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        if ($driver === 'sqlite') {
            $dbFile = dirname(__DIR__, 2) . '/storage/bluecodeba_web.sqlite';
            $pdo = new PDO('sqlite:' . $dbFile, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON;');
            self::$instance = $pdo;
            return self::$instance;
        }

        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '3306');
        $name = Env::get('DB_DATABASE', 'bluecodeba_web');
        $user = Env::get('DB_USERNAME', 'root');
        $pass = Env::get('DB_PASSWORD', '');

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
        self::$instance = new PDO($dsn, $user, $pass, $options);
        return self::$instance;
    }
}
