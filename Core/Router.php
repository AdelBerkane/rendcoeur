<?php

namespace Core;

final class Router
{
    /** @var array<string, array<string, callable|array>> */
    private array $routes = ['GET' => [], 'POST' => []];

    /** @var array<string, callable[]> préfixe => middlewares */
    private array $middlewares = [];

    public function get(string $path, callable|array $handler): void
    {
        $this->routes['GET'][$this->normalize($path)] = $handler;
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->routes['POST'][$this->normalize($path)] = $handler;
    }

    /** Le middleware s'applique au chemin et à tout ce qui est en dessous. */
    public function addMiddleware(string $prefix, callable $middleware): void
    {
        $this->middlewares[$this->normalize($prefix)][] = $middleware;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = $this->normalize(parse_url($uri, PHP_URL_PATH) ?: '/');
        $method = $method === 'HEAD' ? 'GET' : $method;

        $handler = $this->routes[$method][$path] ?? null;

        if ($handler === null) {
            $allowed = array_keys(array_filter($this->routes, fn($r) => isset($r[$path])));
            if ($allowed) {
                http_response_code(405);
                header('Allow: ' . implode(', ', $allowed));
                echo 'Méthode non autorisée.';
                return;
            }
            http_response_code(404);
            View::render('404', ['pageTitle' => 'Page introuvable']);
            return;
        }

        foreach ($this->middlewares as $prefix => $list) {
            if ($path === $prefix || str_starts_with($path, rtrim($prefix, '/') . '/')) {
                foreach ($list as $middleware) {
                    $middleware();
                }
            }
        }

        if (is_array($handler)) {
            [$class, $action] = $handler;
            (new $class())->$action();
            return;
        }

        $handler();
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : $path;
    }
}
