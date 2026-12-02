<?php

declare(strict_types=1);

use Lirandzu\Core\Auth;
use Lirandzu\Core\Database;

function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    return $value === false || $value === null || $value === '' ? $default : (string) $value;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function db(): PDO
{
    return Database::connection();
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $given = (string) ($_POST['_csrf'] ?? '');
    $known = (string) ($_SESSION['_csrf'] ?? '');
    if ($known === '' || !hash_equals($known, $given)) {
        http_response_code(419);
        throw new RuntimeException('A sessão do formulário expirou. Atualize a página e tente novamente.');
    }
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function flash(string $key, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['_flash'][$key] = $value;
        return null;
    }
    $message = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return is_string($message) ? $message : null;
}

function current_user(): ?array
{
    return Auth::user();
}

function config(string $key, mixed $default = null): mixed
{
    static $config;
    $config ??= require dirname(__DIR__, 2) . '/config/app.php';
    return $config[$key] ?? $default;
}

function category_art(string $slug): string
{
    static $map = [
        'vestidos-e-fatos' => 'fashion.svg', 'fotografia-video' => 'photography.svg', 'decoracao' => 'decoration.svg',
        'catering' => 'catering.svg', 'bolos-pastelaria' => 'catering.svg', 'espacos-eventos' => 'hero-wedding.svg',
        'musica-dj' => 'photography.svg', 'beleza-maquilhagem' => 'florals.svg', 'floristas' => 'florals.svg',
        'convites-papelaria' => 'decoration.svg', 'transporte' => 'hero-wedding.svg', 'organizacao-assessoria' => 'decoration.svg',
    ];
    return '/assets/illustrations/' . ($map[$slug] ?? 'decoration.svg');
}

function request_ip_hash(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    return hash_hmac('sha256', $ip, app_secret_key());
}

function app_secret_key(): string
{
    $key = (string) env('APP_KEY', '');
    if (!preg_match('/^[a-f0-9]{64}$/i', $key)) {
        throw new RuntimeException('APP_KEY deve ser configurada como 64 caracteres hexadecimais aleatórios.');
    }
    return $key;
}

function log_event(string $event, array $context = []): void
{
    $safe = array_intersect_key($context, array_flip(['user_id', 'request_id', 'provider_id', 'action', 'reason', 'path']));
    $line = json_encode(['at' => gmdate(DATE_ATOM), 'event' => $event, 'context' => $safe], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    $file = (string) config('log_file');
    if (is_dir(dirname($file)) && is_writable(dirname($file))) {
        file_put_contents($file, ($line ?: '{}') . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
