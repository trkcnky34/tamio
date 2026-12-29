<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Basit desen tabanlı yönlendirici. Örn: /admin/posts/{id}/edit
 */
final class Router
{
    /** @var list<array{method:string, regex:string, handler:array{0:class-string,1:string}}> */
    private array $routes = [];

    public function get(string $pattern, array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    private function add(string $method, string $pattern, array $handler): void
    {
        $parts = preg_split('/(\{[a-zA-Z_][a-zA-Z0-9_]*\})/', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE);
        $regex = '';
        foreach ($parts as $part) {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $part, $match) === 1) {
                $regex .= '(?P<' . $match[1] . '>[^/]+)';
                continue;
            }
            $regex .= preg_quote($part, '#');
        }
        $this->routes[] = [
            'method' => $method,
            'regex' => '#^' . $regex . '/?$#u',
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
        $base = base_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        if ($path === '' || $path === false) {
            $path = '/';
        }
        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches) !== 1) {
                continue;
            }
            $params = array_filter($matches, static fn ($key): bool => is_string($key), ARRAY_FILTER_USE_KEY);
            [$class, $action] = $route['handler'];
            if ($method === 'POST' && str_starts_with($path, '/admin/')) {
                $auditPath = $path;
                register_shutdown_function(static function () use ($method, $auditPath): void {
                    $code = http_response_code();
                    if (($code === false || $code < 400) && Auth::user() !== null) {
                        AuditLog::record('admin.post', 'route', null, $method . ' ' . $auditPath);
                    }
                });
            }
            $controller = new $class();
            $controller->$action(...array_values($params));
            return;
        }

        $controller = new \App\Controllers\SiteController();
        $controller->notFound();
    }
}
