<?php
declare(strict_types=1);
namespace Lirandzu\Core;

final class Router
{
    private array $routes = [];
    public function get(string $path, callable $handler): void { $this->add('GET', $path, $handler); }
    public function post(string $path, callable $handler): void { $this->add('POST', $path, $handler); }
    private function add(string $method, string $path, callable $handler): void {
        $this->routes[$method][rtrim($path, '/') ?: '/'] = $handler;
    }
    public function dispatch(string $method, string $uri): void {
        $path = rtrim(rawurldecode($uri), '/') ?: '/';
        $handler = $this->routes[strtoupper($method)][$path] ?? null;
        if (!$handler) { http_response_code(404); echo 'Página não encontrada.'; return; }
        try { $handler(); }
        catch (\Throwable $e) {
            error_log($e->__toString());
            http_response_code(500);
            echo 'Ocorreu um erro ao processar o pedido.';
        }
    }
}
