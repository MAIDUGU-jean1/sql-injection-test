<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Regex-capable HTTP router with middleware pipeline support.
 */
final class Router
{
    /** @var array<int, array<string, mixed>> */
    private array $routes = [];
    /** @var array<int, mixed> */
    private array $globalMiddleware = [];

    /**
     * @param array<int, mixed> $middleware
     */
    public function addGlobalMiddleware(mixed $middleware): void
    {
        $this->globalMiddleware[] = $middleware;
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<int, mixed> $middleware
     */
    public function get(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<int, mixed> $middleware
     */
    public function post(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<int, mixed> $middleware
     */
    private function addRoute(string $method, string $path, callable|array $handler, array $middleware): void
    {
        $normalized = '/' . trim($path, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        $paramNames = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $matches) use (&$paramNames): string {
            $paramNames[] = $matches[1];
            return '([^/]+)';
        }, $normalized);

        $this->routes[] = [
            'method' => $method,
            'path' => $normalized,
            'regex' => '#^' . $regex . '$#',
            'params' => $paramNames,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $matched = $this->matchRoute($request->method(), $request->path());

        $coreHandler = function (Request $req) use ($matched): Response {
            if ($matched === null) {
                return Response::view('errors/404', [
                    'title' => 'Page Not Found',
                    'path' => $req->path(),
                ], 'public', 404);
            }

            $handler = $matched['handler'];
            $params = $matched['params'];

            if (is_array($handler)) {
                [$class, $method] = $handler;
                $controller = new $class($req);
                $result = $controller->$method(...$params);
            } else {
                $result = $handler($req, ...$params);
            }

            if ($result instanceof Response) {
                return $result;
            }
            return new Response((string) $result);
        };

        $pipeline = array_merge(
            $this->globalMiddleware,
            $matched !== null ? $matched['middleware'] : []
        );

        $next = $coreHandler;
        for ($i = count($pipeline) - 1; $i >= 0; $i--) {
            $mw = $pipeline[$i];
            $next = static function (Request $req) use ($mw, $next): Response {
                $instance = is_string($mw) ? new $mw() : $mw;
                return $instance->handle($req, $next);
            };
        }

        return $next($request);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function matchRoute(string $method, string $path): ?array
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches) === 1) {
                array_shift($matches);
                $decoded = array_map('urldecode', $matches);
                return [
                    'handler' => $route['handler'],
                    'middleware' => $route['middleware'],
                    'params' => $decoded,
                ];
            }
        }
        return null;
    }
}

