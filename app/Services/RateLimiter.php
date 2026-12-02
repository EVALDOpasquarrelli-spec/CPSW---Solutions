<?php

declare(strict_types=1);

namespace Lirandzu\Services;

final class RateLimiter
{
    private static function key(string $identity): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($identity)), app_secret_key());
    }

    public static function allowed(string $identity, int $maxIdentity = 6, int $maxIp = 20): bool
    {
        $query = db()->prepare("SELECT SUM(email_hash=:email) AS identity_count, SUM(ip_hash=:ip) AS ip_count FROM login_attempts WHERE was_successful=0 AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)");
        $query->execute(['email' => self::key($identity), 'ip' => request_ip_hash()]);
        $row = $query->fetch() ?: [];
        return (int) ($row['identity_count'] ?? 0) < $maxIdentity && (int) ($row['ip_count'] ?? 0) < $maxIp;
    }

    public static function record(string $identity, bool $success): void
    {
        $insert = db()->prepare('INSERT INTO login_attempts (email_hash,ip_hash,was_successful) VALUES (:email,:ip,:success)');
        $insert->execute(['email' => self::key($identity), 'ip' => request_ip_hash(), 'success' => $success ? 1 : 0]);
    }
}
