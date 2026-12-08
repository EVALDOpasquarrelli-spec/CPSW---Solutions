<?php
declare(strict_types=1);

use Lirandzu\Core\Router;
use Lirandzu\Controllers\PublicController;
use Lirandzu\Controllers\CustomerController;

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'Lirandzu\\';
    if (!str_starts_with($class, $prefix)) return;
    $relative = substr($class, strlen($prefix));
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) require $file;
});

function env_value(string $key, ?string $default = null): ?string {
    static $loaded = false;
    static $values = [];
    if (!$loaded) {
        $file = BASE_PATH . '/.env';
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
                [$name, $value] = explode('=', $line, 2);
                $values[trim($name)] = trim(trim($value), "\"'");
            }
        }
        $loaded = true;
    }
    return $values[$key] ?? $default;
}

require BASE_PATH . '/app/Support/helpers.php';
date_default_timezone_set(env_value('APP_TIMEZONE', 'Africa/Maputo') ?? 'Africa/Maputo');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('lirandzu_session');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/',
        'secure' => filter_var(env_value('SESSION_SECURE', 'false'), FILTER_VALIDATE_BOOL),
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
}

$router = new Router();
$public = new PublicController();
$customer = new CustomerController();
$router->get('/', [$public, 'home']);
$router->get('/servicos', [$public, 'services']);
$router->get('/pedido', [$customer, 'requestForm']);
$router->post('/pedido', [$customer, 'submitRequest']);
$router->get('/acompanhar', [$customer, 'track']);
$router->post('/acompanhar', [$customer, 'track']);
$router->get('/saude', static function (): void {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'ok';
});

$base = rtrim(parse_url(env_value('APP_URL', '') ?? '', PHP_URL_PATH) ?: '', '/');
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($base !== '' && ($uri === $base || str_starts_with($uri, $base . '/'))) {
    $uri = substr($uri, strlen($base)) ?: '/';
}
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $uri);
