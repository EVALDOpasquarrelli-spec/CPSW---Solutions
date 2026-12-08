<?php
declare(strict_types=1);
function app_url(string $path = '/'): string {
    $base = rtrim(env_value('APP_URL', '') ?? '', '/');
    return $base . '/' . ltrim($path, '/');
}
function asset_url(string $path): string { return app_url('/assets/' . ltrim($path, '/')); }
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return (string)$_SESSION['csrf_token'];
}
