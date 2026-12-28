<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\Middleware;
use App\Middleware\PenerimaProfileMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\SchoolMiddleware;

/**
 * Router sederhana berbasis tabel route.
 * Format route: [METHOD, PATH, [Controller::class, method], middleware[]]
 */
final class Router
{
    /** @var array<string, class-string<Middleware>> */
    private const MIDDLEWARE_MAP = [
        'auth' => AuthMiddleware::class,
        'guest' => GuestMiddleware::class,
        'csrf' => CsrfMiddleware::class,
        'role' => RoleMiddleware::class,
        'school' => SchoolMiddleware::class,
        'penerima_profile' => PenerimaProfileMiddleware::class,
    ];

    /**
     * @param array<int, array{0: string, 1: string, 2: array{0: class-string, 1: string}, 3?: array<int, string>}> $routes
     */
    public function __construct(private array $routes)
    {
    }

    public function dispatch(Request $request): Response
    {
        $pathMatched = false;
        // HEAD dilayani oleh handler GET; Response::send() tidak mengirim body untuk HEAD.
        $requestMethod = $request->method === 'HEAD' ? 'GET' : $request->method;

        foreach ($this->routes as $route) {
            $method = strtoupper((string) $route[0]);
            $pattern = (string) $route[1];
            $middleware = $route[3] ?? [];

            if (preg_match($this->compile($pattern), $request->path, $matches) !== 1) {
                continue;
            }

            $pathMatched = true;

            if ($method !== $requestMethod) {
                continue;
            }

            $params = [];
            foreach ($matches as $name => $value) {
                if (is_string($name)) {
                    $params[$name] = (string) $value;
                }
            }
            $request->params = $params;

            $earlyResponse = $this->runMiddleware($middleware, $request);
            if ($earlyResponse instanceof Response) {
                return $earlyResponse;
            }

            [$class, $action] = $route[2];
            $controller = new $class();
            $result = $controller->$action($request, $params);

            if ($result instanceof Response) {
                return $result;
            }

            return Response::html((string) $result);
        }

        if ($pathMatched) {
            throw new HttpException(405, 'Metode tidak diizinkan untuk alamat ini.');
        }

        throw new HttpException(404, 'Halaman yang Anda cari tidak ditemukan.');
    }

    private function compile(string $pattern): string
    {
        $parts = preg_split('/(\{[a-zA-Z_]+\})/', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $regex = '';

        foreach ($parts as $part) {
            if (preg_match('/^\{([a-zA-Z_]+)\}$/', $part, $match) === 1) {
                $name = $match[1];
                $expr = $name === 'id' ? '[0-9]+' : '[A-Za-z0-9_-]+';
                $regex .= '(?P<' . $name . '>' . $expr . ')';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }

        return '#^' . $regex . '$#';
    }

    /**
     * @param array<int, string> $middleware
     */
    private function runMiddleware(array $middleware, Request $request): ?Response
    {
        foreach ($middleware as $item) {
            $parts = explode(':', $item, 2);
            $name = trim($parts[0]);
            $args = isset($parts[1]) ? array_map('trim', explode(',', $parts[1])) : [];

            $class = self::MIDDLEWARE_MAP[$name] ?? null;
            if ($class === null) {
                throw new HttpException(500, 'Middleware tidak dikenal: ' . $name);
            }

            $instance = new $class();
            $response = $instance->handle($request, $args);
            if ($response instanceof Response) {
                return $response;
            }
        }

        return null;
    }
}
