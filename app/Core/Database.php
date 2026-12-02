<?php

declare(strict_types=1);

namespace Lirandzu\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $url = env('DATABASE_URL');
        if ($url !== null) {
            $parts = parse_url($url);
            if (!is_array($parts) || empty($parts['host']) || empty($parts['path'])) {
                throw new RuntimeException('DATABASE_URL não tem um formato MySQL válido.');
            }
            $scheme = strtolower((string) ($parts['scheme'] ?? 'mysql'));
            if (!in_array($scheme, ['mysql', 'mysql2'], true)) {
                throw new RuntimeException('A plataforma requer um DATABASE_URL compatível com MySQL.');
            }
            $host = $parts['host'];
            $port = $parts['port'] ?? 3306;
            $database = ltrim($parts['path'], '/');
            parse_str((string) ($parts['query'] ?? ''), $query);
            $charset = $query['charset'] ?? 'utf8mb4';
            $username = rawurldecode((string) ($parts['user'] ?? ''));
            $password = rawurldecode((string) ($parts['pass'] ?? ''));
        } else {
            $host = env('DB_HOST', '127.0.0.1');
            $port = (int) env('DB_PORT', '3306');
            $database = env('DB_DATABASE', 'lirandzu');
            $username = env('DB_USERNAME', 'root');
            $password = env('DB_PASSWORD', '');
            $charset = 'utf8mb4';
        }

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $database, $charset);
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];
        if (defined('PDO::MYSQL_ATTR_SSL_CA') && env('DB_SSL_CA')) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = env('DB_SSL_CA');
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }

        try {
            self::$pdo = new PDO($dsn, $username, $password, $options);
            self::$pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            return self::$pdo;
        } catch (PDOException $exception) {
            log_event('database.connection_failed', ['reason' => get_class($exception)]);
            throw new RuntimeException('A base de dados não está disponível. Confirme a configuração antes de tentar novamente.');
        }
    }
}
