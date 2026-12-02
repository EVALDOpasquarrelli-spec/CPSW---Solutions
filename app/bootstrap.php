<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$envFile = $root . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if ($key !== '' && getenv($key) === false) {
            $_ENV[$key] = $value;
            putenv($key . '=' . $value);
        }
    }
}

require_once $root . '/vendor/autoload.php';

$config = require $root . '/config/app.php';
date_default_timezone_set($config['timezone']);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('lirandzu_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $config['session_secure'],
        'httponly' => true,
        'samesite' => $config['session_secure'] ? 'None' : 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'");

set_exception_handler(static function (Throwable $error) use ($config): void {
    log_event('application.unhandled_error', ['reason' => get_class($error), 'path' => (string) ($_SERVER['REQUEST_URI'] ?? '')]);
    $status = http_response_code();
    if ($status < 400) $status = 500;
    http_response_code($status);
    if ($config['debug']) {
        $message = 'Erro interno. Consulte o registo privado da aplicação.';
    } else {
        $message = 'Não foi possível concluir o pedido. Tente novamente ou contacte a equipa LIRANDZU.';
    }
    \Lirandzu\Core\View::render('errors/500', ['message' => $message], 'layouts/main');
});

function app_root(): string { return dirname(__DIR__); }
