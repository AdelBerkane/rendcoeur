<?php

namespace Core;

final class Router
{
    /** @var array<string, array<string, callable|array>> [Classe, méthode, ...arguments] ou callable */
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

    /** Redirection permanente (GET) d'une ancienne adresse vers une nouvelle. */
    public function redirect(string $from, string $to, int $status = 301): void
    {
        $this->get($from, static function () use ($to, $status): void {
            header('Location: ' . $to, true, $status);
        });
    }

    /** Le middleware s'applique au chemin et à tout ce qui est en dessous. */
    public function addMiddleware(string $prefix, callable $middleware): void
    {
        $this->middlewares[$this->normalize($prefix)][] = $middleware;
    }

    public function dispatch(string $method, string $uri): void
    {
        $rawPath = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = $this->normalize($rawPath);
        $method = $method === 'HEAD' ? 'GET' : $method;

        $handler = $this->routes[$method][$path] ?? null;

        // Une seule adresse par page : /en/ → /en.
        if ($handler !== null && $method === 'GET' && $rawPath !== $path) {
            $query = parse_url($uri, PHP_URL_QUERY);
            header('Location: ' . $path . ($query ? '?' . $query : ''), true, 301);
            return;
        }

        if ($handler === null) {
            // Erreurs dans la langue du chemin demandé (/en/… → anglais).
            Lang::set(Lang::fromPath($path));
            $allowed = array_keys(array_filter($this->routes, fn($r) => isset($r[$path])));
            if ($allowed) {
                http_response_code(405);
                header('Allow: ' . implode(', ', $allowed));
                echo Lang::t('error.method_not_allowed');
                return;
            }
            http_response_code(404);
            View::render('404', ['pageTitle' => Lang::t('404.title'), 'isError' => true]);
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
            (new $class())->$action(...array_slice($handler, 2));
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
