<?php
declare(strict_types=1);

final class Router
{
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(string $path): void
    {
        $path = trim($path, '/');
        $path = $path === '' ? 'dashboard' : $path;
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $handler = $this->routes[$method][$path] ?? null;

        if ($handler === null) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'Halaman tidak ditemukan']);
            return;
        }

        $handler();
    }
}
