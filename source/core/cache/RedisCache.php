<?php
declare(strict_types=1);

namespace AqTide\Core\Cache;

use Redis;
use RuntimeException;

/**
 * AqTide Redis 缓存适配器。
 *
 * 支持 Installer 写入的密码、逻辑数据库与 Key 前缀配置。
 */
final class RedisCache implements Cache
{
    private Redis $redis;

    public function __construct(
        string $host,
        int $port = 6379,
        float $timeout = 1.5,
        string $password = '',
        int $database = 0,
        private readonly string $prefix = 'aqtide:'
    ) {
        // ==================== 开始：Redis 连接初始化 ====================
        if (!class_exists(Redis::class)) {
            throw new RuntimeException('Redis 扩展未安装。');
        }

        $this->redis = new Redis();
        if (!$this->redis->connect($host, $port, $timeout)) {
            throw new RuntimeException('Redis 连接失败。');
        }
        if ($password !== '' && !$this->redis->auth($password)) {
            throw new RuntimeException('Redis 密码验证失败。');
        }
        if (!$this->redis->select($database)) {
            throw new RuntimeException('Redis 数据库选择失败。');
        }
        // ==================== 结束：Redis 连接初始化 ====================
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->redis->get($this->key($key));
        if ($value === false) {
            return $default;
        }

        // increment() 使用 Redis 原生整数，普通复杂值继续使用 PHP 序列化。
        if (is_string($value) && preg_match('/^-?\d+$/', $value) === 1) {
            return (int) $value;
        }

        $decoded = @unserialize((string) $value, ['allowed_classes' => false]);

        return $decoded === false && $value !== serialize(false) ? $default : $decoded;
    }

    public function set(string $key, mixed $value, int $ttl = 0): bool
    {
        $stored = is_int($value) ? (string) $value : serialize($value);
        $key = $this->key($key);

        return $ttl > 0
            ? $this->redis->setex($key, $ttl, $stored)
            : $this->redis->set($key, $stored);
    }

    public function delete(string $key): bool
    {
        return $this->redis->del($this->key($key)) >= 0;
    }

    public function increment(string $key, int $amount = 1, int $ttl = 0): int
    {
        // ==================== 开始：Redis 原子计数 ====================
        $script = <<<'LUA'
local value = redis.call('INCRBY', KEYS[1], ARGV[1])
if value == tonumber(ARGV[1]) and tonumber(ARGV[2]) > 0 then
    redis.call('EXPIRE', KEYS[1], ARGV[2])
end
return value
LUA;

        $value = $this->redis->eval(
            $script,
            [$this->key($key), $amount, max(0, $ttl)],
            1
        );

        if (!is_int($value) && !is_numeric($value)) {
            throw new RuntimeException('Redis 原子计数返回无效结果。');
        }

        return (int) $value;
        // ==================== 结束：Redis 原子计数 ====================
    }

    private function key(string $key): string
    {
        return $this->prefix . $key;
    }
}
