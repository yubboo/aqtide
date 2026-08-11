<?php
declare(strict_types=1);

namespace AqTide\Core;

use Closure;
use RuntimeException;

/**
 * AqTide 轻量服务容器。
 *
 * 只解决明确依赖绑定，不引入反射式自动装配，避免隐藏依赖。
 */
final class Container
{
    /** @var array<string, mixed> */
    private array $instances = [];

    /** @var array<string, Closure(self): mixed> */
    private array $factories = [];

    public function set(string $id, mixed $value): void
    {
        $this->instances[$id] = $value;
    }

    /**
     * 注册只实例化一次的服务工厂。
     *
     * @param Closure(self): mixed $factory
     */
    public function singleton(string $id, Closure $factory): void
    {
        $this->factories[$id] = $factory;
    }

    public function has(string $id): bool
    {
        return array_key_exists($id, $this->instances)
            || array_key_exists($id, $this->factories);
    }

    public function get(string $id): mixed
    {
        // ===== 服务解析：开始 =====
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        if (!array_key_exists($id, $this->factories)) {
            throw new RuntimeException('未注册的 AqTide 服务：' . $id);
        }

        $this->instances[$id] = ($this->factories[$id])($this);
        unset($this->factories[$id]);

        return $this->instances[$id];
        // ===== 服务解析：结束 =====
    }
}
