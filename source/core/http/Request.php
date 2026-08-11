<?php
declare(strict_types=1);

namespace AqTide\Core\Http;

/**
 * AqTide HTTP 请求对象。
 */
final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, string> $cookies
     * @param array<string, mixed> $server
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly array $post = [],
        private readonly array $cookies = [],
        private readonly array $server = []
    ) {
    }

    public static function capture(): self
    {
        // ===== 全局请求采集：开始 =====
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        return new self(
            $method,
            '/' . ltrim($path, '/'),
            $_GET,
            $_POST,
            array_map('strval', $_COOKIE),
            $_SERVER
        );
        // ===== 全局请求采集：结束 =====
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $value = $this->server[$key] ?? $default;

        return is_scalar($value) ? (string) $value : $default;
    }

    /**
     * 返回 Web 服务器确认的远端地址。
     *
     * 不直接信任 X-Forwarded-For，避免未配置可信代理时被客户端伪造。
     */
    public function ip(): string
    {
        $value = $this->server['REMOTE_ADDR'] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }
}
