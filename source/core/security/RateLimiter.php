<?php
declare(strict_types=1);

namespace AqTide\Core\Security;

use AqTide\Core\Cache\Cache;

/**
 * AqTide 统一限流器。
 *
 * 0.1.30 起基于 Cache 的原子计数实现，PHP-FPM 多进程与 Redis 场景都能共享限制状态。
 */
final class RateLimiter
{
    public function __construct(private readonly Cache $cache)
    {
    }

    public function allow(string $key, int $limit, int $windowSeconds): bool
    {
        if ($limit < 1 || $windowSeconds < 1) {
            return false;
        }

        // ==================== 开始：固定时间窗限流 ====================
        $window = intdiv(time(), $windowSeconds);
        $bucketKey = 'rate:' . hash('sha256', $key . ':' . $window);
        $count = $this->cache->increment($bucketKey, 1, $windowSeconds + 5);

        return $count <= $limit;
        // ==================== 结束：固定时间窗限流 ====================
    }

    public function reset(string $key, int $windowSeconds): void
    {
        if ($windowSeconds < 1) {
            return;
        }

        $window = intdiv(time(), $windowSeconds);
        $bucketKey = 'rate:' . hash('sha256', $key . ':' . $window);
        $this->cache->delete($bucketKey);
    }
}
