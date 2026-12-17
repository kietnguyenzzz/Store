<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, regex:string, params:array<int,string>, handler:mixed, csrf:bool}> */
    private array $routes = [];

    public function get(string $pattern, callable|array $handler): void
    {
        $this->add('GET', $pattern, $handler, false);
    }

    public function post(string $pattern, callable|array $handler, bool $csrf = true): void
    {
        $this->add('POST', $pattern, $handler, $csrf);
    }

    private function add(string $method, string $pattern, callable|array $handler, bool $csrf): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }
        $params = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m) use (&$params): string {
            $params[] = $m[1];
            return '([^/]+)';
        }, $normalized);

        $this->routes[] = [
            'method' => $method,
            'pattern' => $normalized,
            'regex' => '#^' . $regex . '$#',
            'params' => $params,
            'handler' => $handler,
            'csrf' => $csrf,
        ];
    }

    public function dispatch(Request $request): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method()) {
                continue;
            }
            if (!preg_match($route['regex'], $request->path(), $matches)) {
                continue;
            }
            if ($route['csrf'] && $request->method() === 'POST') {
                Csrf::requireValid($request);
            }

            array_shift($matches);
            $routeParams = [];
            foreach ($route['params'] as $i => $name) {
                $routeParams[$name] = urldecode((string) ($matches[$i] ?? ''));
            }

            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $method] = $handler;
                $controller = new $class();
                $controller->$method($request, $routeParams);
                return;
            }
            $handler($request, $routeParams);
            return;
        }

        if ($request->expectsJson()) {
            Response::json(['error' => 'Not Found', 'path' => $request->path()], 404);
            return;
        }
        Response::html(View::render('errors/404', ['pageTitle' => 'Không tìm thấy trang']), 404);
    }
}
