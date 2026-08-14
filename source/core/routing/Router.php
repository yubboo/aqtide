<?php
declare(strict_types=1);

namespace AqTide\Core\Routing;

use AqTide\Core\Http\Request;
use AqTide\Core\Http\Response;
use RuntimeException;

/**
 * AqTide 轻量路由器。
 */
final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    /** @var array<string, Route> */
    private array $named = [];

    public function get(string $path, callable $handler, ?string $name = null): void
    {
        $this->add('GET', $path, $handler, $name);
    }

    public function post(string $path, callable $handler, ?string $name = null): void
    {
        $this->add('POST', $path, $handler, $name);
    }

    public function add(string $method, string $path, callable $handler, ?string $name = null): void
    {
        $route = new Route(strtoupper($method), $this->normalize($path), $handler, $name);
        $this->routes[] = $route;

        if ($name !== null) {
            if (isset($this->named[$name])) {
                throw new RuntimeException('重复路由名称：' . $name);
            }
            $this->named[$name] = $route;
        }
    }

    public function dispatch(Request $request): Response
    {
        // ===== 路由匹配：开始 =====
        foreach ($this->routes as $route) {
            if ($route->method !== $request->method()) {
                continue;
            }

            $parameters = $this->match($route->path, $request->path());
            if ($parameters === null) {
                continue;
            }

            $result = ($route->handler)($parameters, $request);

            if ($result instanceof Response) {
                return $result;
            }

            return Response::html((string) $result);
        }

        return Response::html('<h1>404</h1><p>页面不存在。</p>', 404);
        // ===== 路由匹配：结束 =====
    }

    /**
     * 根据命名路由生成 URL。
     *
     * @param array<string, scalar> $parameters
     */
    public function url(string $name, array $parameters = []): string
    {
        if (!isset($this->named[$name])) {
            throw new RuntimeException('不存在的路由名称：' . $name);
        }

        $path = $this->named[$name]->path;
        foreach ($parameters as $key => $value) {
            $value = (string) $value;
            $catchAll = implode('/', array_map(
                static fn (string $segment): string => rawurlencode($segment),
                explode('/', str_replace('\\', '/', $value))
            ));
            $path = str_replace('{' . $key . '...}', $catchAll, $path);
            $path = str_replace('{' . $key . '}', rawurlencode($value), $path);
        }

        if (preg_match('/\{[A-Za-z_][A-Za-z0-9_]*(?:\.\.\.)?\}/', $path) === 1) {
            throw new RuntimeException('命名路由缺少必要参数：' . $name);
        }

        return $path;
    }

    private function normalize(string $path): string
    {
        if ($path === '') {
            return '/';
        }

        return '/' . trim($path, '/');
    }

    /**
     * @return array<string, string>|null
     */
    private function match(string $routePath, string $requestPath): ?array
    {
        // ===== 动态路由表达式构建：开始 =====
        $names = [];
        $regex = '';
        $cursor = 0;

        preg_match_all(
            '/\{([A-Za-z_][A-Za-z0-9_]*)(\.\.\.)?\}/',
            $routePath,
            $matches,
            PREG_OFFSET_CAPTURE
        );

        foreach ($matches[0] as $index => $match) {
            [$token, $offset] = $match;
            $literal = substr($routePath, $cursor, $offset - $cursor);
            $regex .= preg_quote($literal, '#');
            $regex .= (($matches[2][$index][0] ?? '') === '...') ? '(.+)' : '([^/]+)';
            $names[] = $matches[1][$index][0];
            $cursor = $offset + strlen($token);
        }

        $regex .= preg_quote(substr($routePath, $cursor), '#');
        $regex = '#^' . $regex . '$#';
        // ===== 动态路由表达式构建：结束 =====

        if (preg_match($regex, $requestPath, $values) !== 1) {
            return null;
        }

        array_shift($values);
        $parameters = [];
        foreach ($names as $index => $name) {
            $parameters[$name] = rawurldecode((string) ($values[$index] ?? ''));
        }

        return $parameters;
    }
}
