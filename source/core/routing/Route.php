<?php
declare(strict_types=1);

namespace AqTide\Core\Routing;

use Closure;

/**
 * 单条 AqTide 路由定义。
 */
final class Route
{
    public readonly Closure $handler;

    public function __construct(
        public readonly string $method,
        public readonly string $path,
        callable $handler,
        public readonly ?string $name = null
    ) {
        $this->handler = Closure::fromCallable($handler);
    }
}
