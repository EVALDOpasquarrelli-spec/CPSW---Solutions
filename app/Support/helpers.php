<?php
declare(strict_types=1);
function app_url(string $path = '/'): string {
    $base = rtrim(env_value('APP_URL', '') ?? '', '/');
    return $base . '/' . ltrim($path, '/');
}
function asset_url(string $path): string { return app_url('/assets/' . ltrim($path, '/')); }
