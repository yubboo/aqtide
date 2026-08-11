<?php
declare(strict_types=1);

namespace AqTide\Core\Routing;

/**
 * 路由集合辅助对象。
 *
 * 0.1.0 暂作为稳定扩展点，后续用于路由缓存与分组。
 */
final class RouteCollection
{
    /** @var list<Route> */
    private array $items = [];

    public function add(Route $route): void
    {
        $this->items[] = $route;
    }

    /** @return list<Route> */
    public function all(): array
    {
        return $this->items;
    }
}
