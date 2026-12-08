<?php
declare(strict_types=1);
namespace Lirandzu\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;
    public static function connection(): PDO {
        if (self::$connection instanceof PDO) return self::$connection;
        $host = env_value('DB_HOST', '127.0.0.1');
        $port = env_value('DB_PORT', '3306');
        $name = env_value('DB_DATABASE', 'lirandzu');
        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
        try {
            self::$connection = new PDO($dsn, env_value('DB_USERNAME', 'root') ?? 'root', env_value('DB_PASSWORD', '') ?? '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            return self::$connection;
        } catch (PDOException $e) {
            throw new RuntimeException('Não foi possível estabelecer ligação à base de dados.', 0, $e);
        }
    }
}
