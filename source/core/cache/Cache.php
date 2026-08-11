<?php
declare(strict_types=1);

namespace AqTide\Core\Cache;

/**
 * AqTide 缓存统一契约。
 */
interface Cache
{
    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value, int $ttl = 0): bool;

    public function delete(string $key): bool;

    /**
     * 原子递增整数缓存值，并在首次写入时附加过期时间。
     *
     * 主要用于限流、计数等并发场景，避免业务层自行拼接“读取再写入”的竞态逻辑。
     */
    public function increment(string $key, int $amount = 1, int $ttl = 0): int;
}
