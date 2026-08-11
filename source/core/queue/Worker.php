<?php
declare(strict_types=1);

namespace AqTide\Core\Queue;

/**
 * AqTide Queue Worker 扩展点。
 *
 * 0.1.0 先固定接口边界，具体后台消费策略将在后续版本实现。
 */
final class Worker
{
    public function runOnce(): bool
    {
        return false;
    }
}
