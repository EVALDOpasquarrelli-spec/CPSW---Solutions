<?php

declare(strict_types=1);

namespace Lirandzu\Core;

use PDO;

final class Auth
{
    private static ?array $user = null;

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $id = (int) ($_SESSION['auth_user_id'] ?? 0);
        if ($id < 1) {
            return null;
        }
        $now = time();
        $lastActivity = (int) ($_SESSION['auth_last_activity'] ?? 0);
        $signedInAt = (int) ($_SESSION['auth_since'] ?? 0);
        if ($lastActivity < 1 || $signedInAt < 1 || $now - $lastActivity > 1800 || $now - $signedInAt > 43200) {
            self::logout();
            return null;
        }
        $_SESSION['auth_last_activity'] = $now;
        $statement = db()->prepare('SELECT u.id, u.email, u.name, u.status, GROUP_CONCAT(DISTINCT r.name ORDER BY r.name) AS role_names FROM users u JOIN user_roles ur ON ur.user_id = u.id JOIN roles r ON r.id = ur.role_id WHERE u.id = :id GROUP BY u.id');
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();
        if (!$user || $user['status'] !== 'active') {
            self::logout();
            return null;
        }
        $user['roles'] = $user['role_names'] ? explode(',', $user['role_names']) : [];
        unset($user['role_names']);
        self::$user = $user;
        return self::$user;
    }

    public static function attempt(string $email, string $password): bool
    {
        $statement = db()->prepare('SELECT u.id, u.password_hash, u.status, GROUP_CONCAT(DISTINCT r.name) AS role_names FROM users u LEFT JOIN user_roles ur ON ur.user_id=u.id LEFT JOIN roles r ON r.id=ur.role_id WHERE u.email=:email GROUP BY u.id LIMIT 1');
        $statement->execute(['email' => mb_strtolower(trim($email))]);
        $user = $statement->fetch();
        if (!$user || $user['status'] !== 'active' || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['auth_user_id'] = (int) $user['id'];
        $_SESSION['auth_since'] = time();
        $_SESSION['auth_last_activity'] = time();
        $update = db()->prepare('UPDATE users SET last_login_at=NOW() WHERE id=:id');
        $update->execute(['id' => $user['id']]);
        self::$user = null;
        return true;
    }

    public static function hasRole(string|array $roles): bool
    {
        $user = self::user();
        if (!$user) return false;
        return (bool) array_intersect((array) $roles, $user['roles']);
    }

    public static function requireRole(string|array $roles): void
    {
        if (!self::hasRole($roles)) {
            if (!self::user()) {
                flash('error', 'Inicie sessão para continuar.');
                redirect('/login');
            }
            http_response_code(403);
            throw new \RuntimeException('A sua conta não tem permissão para esta ação.');
        }
    }

    public static function logout(): void
    {
        self::$user = null;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $params['path'], 'domain' => $params['domain'], 'secure' => $params['secure'], 'httponly' => true, 'samesite' => $params['samesite'] ?: 'Lax']);
        }
        session_destroy();
    }
}
