<?php

declare(strict_types=1);

namespace Lirandzu\Core;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, regex:string, callback:callable}> */
    private array $routes = [];

    public function get(string $pattern, callable $callback): void { $this->add('GET', $pattern, $callback); }
    public function post(string $pattern, callable $callback): void { $this->add('POST', $pattern, $callback); }

    private function add(string $method, string $pattern, callable $callback): void
    {
        $quoted = preg_quote($pattern, '~');
        $regex = preg_replace_callback('/\\\{([a-zA-Z_][a-zA-Z0-9_]*)\\\}/', static fn($m) => '(?P<' . $m[1] . '>[^/]+)', $quoted);
        $this->routes[] = ['method' => $method, 'pattern' => $pattern, 'regex' => '~^' . $regex . '$~D', 'callback' => $callback];
    }

    public function dispatch(string $method, string $path): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method) || !preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            $params = array_filter($matches, static fn($key) => is_string($key), ARRAY_FILTER_USE_KEY);
            ($route['callback'])(...array_values($params));
            return;
        }
        http_response_code(404);
        View::render('errors/404', [], 'layouts/main');
    }
}
