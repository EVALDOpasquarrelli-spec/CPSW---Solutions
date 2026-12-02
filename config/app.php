<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'LIRANDZU — LC CONSULTORIA'),
    'env' => env('APP_ENV', 'production'),
    'debug' => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
    'url' => rtrim(env('APP_URL', ''), '/'),
    'timezone' => env('APP_TIMEZONE', 'Africa/Maputo'),
    'session_secure' => filter_var(env('SESSION_SECURE', 'true'), FILTER_VALIDATE_BOOL),
    'currency' => env('DEFAULT_CURRENCY', 'MZN'),
    'show_professional_link' => filter_var(env('SHOW_PROFESSIONAL_LINK', 'false'), FILTER_VALIDATE_BOOL),
    'upload_max_bytes' => (int) env('UPLOAD_MAX_BYTES', '5242880'),
    'storage_private' => dirname(__DIR__) . '/storage/private',
    'log_file' => dirname(__DIR__) . '/storage/logs/app.log',
];
